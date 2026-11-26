<?php

namespace App\Support\Stores;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Read-only staff allocation of a pool's staff amount for one cycle.
 *
 * score = 0.7 x base share + 0.3 x activity share (base share alone if nobody
 * recorded activity). Base points = role weight per day assigned (Lagos days,
 * end day inclusive). Assistant scores are capped at a fraction of the top
 * coordinator score; each coordinator is capped at a share of the whole pool,
 * with the excess redistributed to uncapped staff (or to the reserve if none).
 * Largest-remainder cents, ties to the lowest user id. Writes nothing.
 */
class StorePoolAllocator
{
    private const SCALE = 8;

    private string $tz;

    public function __construct(
        private readonly Store $store,
        private readonly array $cycle,
        private readonly array $calculation,
    ) {
        if (! ($cycle['ready'] ?? false)) {
            throw new InvalidArgumentException('The cycle is not complete.');
        }

        $this->tz = StoreDashboardMetrics::timezone();
    }

    public function allocate(): array
    {
        $dates = array_column($this->cycle['days'], 'business_date');
        $presence = $this->presence($dates);

        if ($presence === []) {
            return [
                'verdict' => 'held',
                'hold_reasons' => ['no_eligible_staff'],
                'shares' => [],
                'unallocated_to_reserve' => '0.00',
                'total_allocated' => '0.00',
            ];
        }

        $coordWeight = number_format((float) config('stores.pool_coordinator_weight', 1.5), 4, '.', '');
        $assistantCap = number_format((float) config('stores.pool_assistant_cap', 0.90), 4, '.', '');
        $ceilingRate = number_format((float) config('stores.pool_coordinator_ceiling', 0.40), 4, '.', '');

        $info = [];
        $baseTotal = '0';

        foreach ($presence as $userId => $byDate) {
            $coordDays = count(array_filter($byDate, fn ($r) => $r === StoreStaff::ROLE_COORDINATOR));
            $assistDays = count($byDate) - $coordDays;
            $base = bcadd(bcmul((string) $coordDays, $coordWeight, 4), (string) $assistDays, 4);

            $info[$userId] = [
                'role' => $coordDays >= $assistDays ? StoreStaff::ROLE_COORDINATOR : StoreStaff::ROLE_ASSISTANT,
                'coordinator_days' => $coordDays,
                'assistant_days' => $assistDays,
                'base' => $base,
            ];
            $baseTotal = bcadd($baseTotal, $base, 4);
        }

        $activity = $this->activity($dates, $presence);
        $activityTotal = array_sum($activity);

        $score = [];
        foreach ($info as $userId => $row) {
            $baseShare = bcdiv($row['base'], $baseTotal, self::SCALE);
            $score[$userId] = $activityTotal > 0
                ? bcadd(
                    bcmul('0.7', $baseShare, self::SCALE),
                    bcmul('0.3', bcdiv((string) ($activity[$userId] ?? 0), (string) $activityTotal, self::SCALE), self::SCALE),
                    self::SCALE
                )
                : $baseShare;
        }

        // Assistants never out-score the top coordinator.
        $scoreCapped = [];
        $coordScores = array_filter($score, fn ($s, $u) => $info[$u]['role'] === StoreStaff::ROLE_COORDINATOR, ARRAY_FILTER_USE_BOTH);

        if ($coordScores !== []) {
            $top = '0';
            foreach ($coordScores as $s) {
                if (bccomp($s, $top, self::SCALE) > 0) {
                    $top = $s;
                }
            }
            $limit = bcmul($top, $assistantCap, self::SCALE);

            foreach ($score as $userId => $s) {
                if ($info[$userId]['role'] === StoreStaff::ROLE_ASSISTANT && bccomp($s, $limit, self::SCALE) > 0) {
                    $score[$userId] = $limit;
                    $scoreCapped[$userId] = true;
                }
            }
        }

        $staffAmount = $this->calculation['staff_amount'];
        $ceiling = bcmul($this->calculation['pool_amount'], $ceilingRate, 2);

        [$amounts, $ceilingHit, $unallocated] = $this->distribute($score, $info, $staffAmount, $ceiling);

        $active = User::query()->whereIn('id', array_keys($info))->pluck('is_active', 'id');

        ksort($info);
        $shares = [];
        $allocated = '0.00';

        foreach ($info as $userId => $row) {
            $amount = $amounts[$userId] ?? '0.00';
            $allocated = bcadd($allocated, $amount, 2);

            $shares[] = [
                'user_id' => (int) $userId,
                'role' => $row['role'],
                'coordinator_days' => $row['coordinator_days'],
                'assistant_days' => $row['assistant_days'],
                'points' => $row['base'],
                'activity_count' => $activity[$userId] ?? 0,
                'score' => $score[$userId],
                'amount' => $amount,
                'score_capped' => isset($scoreCapped[$userId]),
                'ceiling_applied' => isset($ceilingHit[$userId]),
                'is_active' => (bool) ($active[$userId] ?? false),
            ];
        }

        return [
            'verdict' => 'allocatable',
            'hold_reasons' => [],
            'shares' => $shares,
            'unallocated_to_reserve' => $unallocated,
            'total_allocated' => $allocated,
        ];
    }

    /** @return array<int, array<string,string>> userId => date => role (coordinator wins a shared day) */
    private function presence(array $dates): array
    {
        $map = [];

        foreach (StoreStaff::query()->where('store_id', $this->store->id)->get() as $a) {
            $start = $a->starts_at->copy()->setTimezone($this->tz)->toDateString();
            $end = $a->ends_at ? $a->ends_at->copy()->setTimezone($this->tz)->toDateString() : null;

            foreach ($dates as $d) {
                if ($d < $start || ($end !== null && $d > $end)) {
                    continue;
                }
                if (($map[$a->user_id][$d] ?? null) === StoreStaff::ROLE_COORDINATOR) {
                    continue;
                }
                $map[$a->user_id][$d] = $a->role;
            }
        }

        return $map;
    }

    /** Recorded sales, payments and expenses per eligible user, on days they were assigned. */
    private function activity(array $dates, array $presence): array
    {
        $min = min($dates);
        $max = max($dates);
        $fromUtc = Carbon::createFromFormat('Y-m-d', $min, $this->tz)->startOfDay()->utc()->format('Y-m-d H:i:s');
        $toUtc = Carbon::createFromFormat('Y-m-d', $max, $this->tz)->endOfDay()->utc()->format('Y-m-d H:i:s');

        $counts = [];
        $count = function ($userId, string $date) use (&$counts, $presence): void {
            if ($userId === null || ! isset($presence[$userId][$date])) {
                return;
            }
            $counts[$userId] = ($counts[$userId] ?? 0) + 1;
        };
        $lagos = fn ($utc) => Carbon::parse($utc, 'UTC')->setTimezone($this->tz)->toDateString();

        foreach (DB::table('stock_sales')
            ->where('store_id', $this->store->id)
            ->whereBetween('sold_at', [$fromUtc, $toUtc])
            ->get(['created_by', 'sold_at']) as $row) {
            $count($row->created_by, $lagos($row->sold_at));
        }

        foreach (DB::table('stock_sale_payments as p')
            ->join('stock_sales as s', 's.id', '=', 'p.stock_sale_id')
            ->where('s.store_id', $this->store->id)
            ->whereBetween('p.paid_at', [$fromUtc, $toUtc])
            ->get(['p.received_by', 'p.paid_at']) as $row) {
            $count($row->received_by, $lagos($row->paid_at));
        }

        foreach (DB::table('store_expenses as e')
            ->join('store_daily_cash_records as r', 'r.id', '=', 'e.store_daily_cash_record_id')
            ->where('e.store_id', $this->store->id)
            ->whereDate('r.business_date', '>=', $min)
            ->whereDate('r.business_date', '<=', $max)
            ->get(['e.recorded_by', 'r.business_date']) as $row) {
            $count($row->recorded_by, substr((string) $row->business_date, 0, 10));
        }

        return $counts;
    }

    /** @return array{0: array<int,string>, 1: array<int,bool>, 2: string} amounts, ceiling-hit users, unallocated */
    private function distribute(array $score, array $info, string $staffAmount, string $ceiling): array
    {
        $free = array_keys($score);
        $remaining = $staffAmount;
        $amounts = [];
        $hit = [];

        while ($free !== []) {
            $freeTotal = '0';
            foreach ($free as $u) {
                $freeTotal = bcadd($freeTotal, $score[$u], self::SCALE);
            }
            if (bccomp($freeTotal, '0', self::SCALE) <= 0) {
                break;
            }

            $capped = [];
            foreach ($free as $u) {
                if ($info[$u]['role'] !== StoreStaff::ROLE_COORDINATOR) {
                    continue;
                }
                $amount = bcdiv(bcmul($remaining, $score[$u], self::SCALE), $freeTotal, self::SCALE);
                if (bccomp($amount, $ceiling, self::SCALE) > 0) {
                    $capped[] = $u;
                }
            }

            if ($capped === []) {
                return [$amounts + $this->largestRemainder($free, $score, $remaining, $freeTotal), $hit, '0.00'];
            }

            foreach ($capped as $u) {
                $amounts[$u] = $ceiling;
                $hit[$u] = true;
                $remaining = bcsub($remaining, $ceiling, 2);
            }
            $free = array_values(array_diff($free, $capped));
        }

        return [$amounts, $hit, $remaining];
    }

    private function largestRemainder(array $free, array $score, string $remaining, string $freeTotal): array
    {
        $floor = [];
        $fraction = [];
        $given = '0.00';

        foreach ($free as $u) {
            $exact = bcdiv(bcmul($remaining, $score[$u], self::SCALE), $freeTotal, self::SCALE);
            $floor[$u] = bcadd($exact, '0', 2);
            $fraction[$u] = bcsub($exact, $floor[$u], self::SCALE);
            $given = bcadd($given, $floor[$u], 2);
        }

        $cents = (int) bcmul(bcsub($remaining, $given, 2), '100', 0);

        $order = $free;
        usort($order, function ($a, $b) use ($fraction) {
            $cmp = bccomp($fraction[$b], $fraction[$a], self::SCALE);

            return $cmp !== 0 ? $cmp : $a <=> $b;
        });

        foreach (array_slice($order, 0, max(0, $cents)) as $u) {
            $floor[$u] = bcadd($floor[$u], '0.01', 2);
        }

        return $floor;
    }
}
