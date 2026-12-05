<?php

namespace App\Support\Arbitrage;

use App\Models\ArbitragePool;
use App\Models\ArbitragePoolShare;
use App\Models\User;
use Carbon\Carbon;

/**
 * Read-only: what a partner may see about where the money is. Aggregates only,
 * taken from the frozen snapshot of each finalized pool, plus the partner's own
 * proportional share. No store names, no other partner's figures.
 */
class ArbitrageFundsView
{
    private const HISTORY = 10;

    public static function forUser(User $user): array
    {
        $pools = ArbitragePool::query()
            ->with('cycle')
            ->orderByDesc('arbitrage_cycle_id')
            ->limit(60)
            ->get();

        $shares = ArbitragePoolShare::query()
            ->where('user_id', $user->id)
            ->whereIn('arbitrage_pool_id', $pools->pluck('id')->all())
            ->get()
            ->keyBy('arbitrage_pool_id');

        $position = null;

        foreach ($pools as $pool) {
            $cover = $pool->snapshot['calculation']['cover'] ?? null;

            if ($cover === null) {
                continue;
            }

            $share = $shares[$pool->id] ?? null;
            $fraction = $share ? self::fraction((string) $share->principal, (string) $pool->total_principal) : '0.000000';

            $position = [
                'cycle_number' => $pool->cycle->cycle_number,
                'as_of' => $pool->cycle->end_date->toDateString(),
                'share_percent' => self::percent($fraction),
                'items' => collect([
                    'stock' => 'Stock at cost',
                    'sale_receivables' => 'Unpaid sales',
                    'credit_receivables' => 'Credit owed to us',
                    'cash' => 'Counted cash and bank',
                    'assets' => 'Total assets',
                    'debts' => 'Debts we owe',
                    'principal' => 'Total partner principal',
                ])->map(fn ($label, $key) => [
                    'label' => $label,
                    'total' => $cover[$key],
                    'yours' => self::part($cover[$key], $fraction),
                ])->values()->all(),
                'cover_ratio' => $cover['cover_ratio'],
                'threshold' => $cover['threshold'],
                'meets_threshold' => $cover['meets_threshold'],
            ];

            break;
        }

        $history = [];
        $creditedYear = '0.00';
        $weighted = '0.00';
        $dayTotal = 0;
        $cycles = 0;
        $cutoff = Carbon::now()->subDays(365)->toDateString();

        foreach ($pools as $pool) {
            $share = $shares[$pool->id] ?? null;
            $elapsed = (int) ($pool->elapsed_days ?: $pool->snapshot['calculation']['elapsed_days'] ?? 0);

            if ($elapsed === 0) {
                $elapsed = max(1, $pool->cycle->start_date->diffInDays($pool->cycle->end_date) + 1);
            }

            $principal = $share ? (string) $share->principal : '0.00';
            $credited = $share ? (string) $share->amount : '0.00';

            $annualised = bccomp($principal, '0', 2) > 0
                ? StoreNetProfit::round(
                    bcdiv(bcmul($credited, '36500', 6), bcmul($principal, (string) $elapsed, 6), 6),
                    2
                )
                : null;

            if (count($history) < self::HISTORY) {
                $history[] = [
                    'cycle_number' => $pool->cycle->cycle_number,
                    'from' => $pool->cycle->start_date->toDateString(),
                    'to' => $pool->cycle->end_date->toDateString(),
                    'company_profit' => (string) $pool->total_net_profit,
                    'pool' => (string) $pool->pool_amount,
                    'principal' => $principal,
                    'credited' => $credited,
                    'annualised' => $annualised,
                ];
            }

            if ($pool->cycle->end_date->toDateString() >= $cutoff && bccomp($principal, '0', 2) > 0) {
                $creditedYear = bcadd($creditedYear, $credited, 2);
                $weighted = bcadd($weighted, bcmul($principal, (string) $elapsed, 2), 2);
                $dayTotal += $elapsed;
                $cycles++;
            }
        }

        $yearReturn = bccomp($weighted, '0', 2) > 0
            ? StoreNetProfit::round(bcdiv(bcmul($creditedYear, '36500', 6), $weighted, 6), 2)
            : null;

        return [
            'position' => $position,
            'history' => $history,
            'trailing' => [
                'credited' => $creditedYear,
                'cycles' => $cycles,
                'days' => $dayTotal,
                'annualised' => $yearReturn,
            ],
        ];
    }

    private static function fraction(string $part, string $whole): string
    {
        if (bccomp($whole, '0', 2) <= 0 || bccomp($part, '0', 2) <= 0) {
            return '0.000000';
        }

        $value = bcdiv($part, $whole, 6);

        return bccomp($value, '1', 6) > 0 ? '1.000000' : $value;
    }

    private static function part(string $total, string $fraction): string
    {
        return StoreNetProfit::round(bcmul($total, $fraction, 6), 2);
    }

    private static function percent(string $fraction): string
    {
        return StoreNetProfit::round(bcmul($fraction, '100', 6), 2);
    }
}
