<?php

namespace App\Support\Arbitrage;

use App\Models\ArbitragePrincipalEntry;
use App\Models\User;
use InvalidArgumentException;

/**
 * Read-only: splits a cycle's pool among partners in proportion to their
 * principal at the cycle start (entries whose effective_after is before the
 * cycle's first business date). Each share is floored to the cent; whatever is
 * left (cent dust, or the whole pool when nobody has principal) is the
 * remainder, which the finalizer books to the company reserve. Writes nothing.
 */
class ArbitrageAllocator
{
    public function __construct(private readonly array $calculation)
    {
        foreach (['from', 'pool_amount'] as $key) {
            if (! isset($calculation[$key])) {
                throw new InvalidArgumentException('The calculation is incomplete.');
            }
        }
    }

    public function allocate(): array
    {
        $from = (string) $this->calculation['from'];
        $pool = (string) $this->calculation['pool_amount'];

        $principals = [];

        foreach (ArbitragePrincipalEntry::query()
            ->whereDate('effective_after', '<', $from)
            ->get(['user_id', 'amount']) as $entry) {
            $principals[$entry->user_id] = bcadd($principals[$entry->user_id] ?? '0.00', (string) $entry->amount, 2);
        }

        $principals = array_filter($principals, fn ($value) => bccomp($value, '0', 2) > 0);
        ksort($principals);

        $users = User::query()->whereIn('id', array_keys($principals))->get()->keyBy('id');

        $total = '0.00';
        foreach ($principals as $principal) {
            $total = bcadd($total, $principal, 2);
        }

        $poolCents = self::cents($pool);
        $totalCents = self::cents($total);
        $payable = bccomp($poolCents, '0', 0) > 0 && bccomp($totalCents, '0', 0) > 0;

        $shares = [];
        $distributedCents = '0';

        foreach ($principals as $userId => $principal) {
            $shareCents = $payable
                ? bcdiv(bcmul($poolCents, self::cents($principal), 0), $totalCents, 0)
                : '0';

            $distributedCents = bcadd($distributedCents, $shareCents, 0);

            $user = $users[$userId];

            $shares[] = [
                'user_id' => (int) $userId,
                'name' => $user->name,
                'is_active' => (bool) $user->is_active,
                'principal' => $principal,
                'amount' => self::fromCents($shareCents),
            ];
        }

        $distributed = self::fromCents($distributedCents);

        return [
            'total_principal' => $total,
            'partners' => count($shares),
            'shares' => $shares,
            'distributed' => $distributed,
            'remainder' => bcsub($pool, $distributed, 2),
        ];
    }

    private static function cents(string $amount): string
    {
        return bcmul($amount, '100', 0);
    }

    private static function fromCents(string $cents): string
    {
        return bcdiv($cents, '100', 2);
    }
}
