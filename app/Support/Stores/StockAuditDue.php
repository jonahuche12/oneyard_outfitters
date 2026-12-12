<?php

namespace App\Support\Stores;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Read-only: decides which stock items in a store are due for audit and why.
 *
 * An item is due when any of these holds:
 *  - interval:      audit_interval_days have passed since its last audit. If it
 *                   was never audited, counting starts from the later of its
 *                   stock-level registration date and audit_clock_start_date.
 *  - half_life:     units sold since the last audit are at least
 *                   audit_half_life_ratio of the base quantity (the expected
 *                   quantity at the last audit plus everything added since;
 *                   if never audited, everything ever added).
 *  - after_failure: the last audit failed and audit_after_failure_days have
 *                   passed since it.
 *
 * "Sold" is sale_out only. An item with no available stock and nothing added
 * since its last audit is not due: there is nothing to count.
 * All dates are business days in config('stores.timezone').
 */
class StockAuditDue
{
    private const ADDITIONS = [
        'opening_stock',
        'manual_addition',
        'intake',
        'processing_in',
        'consignment_release',
        'consignment_return_in',
        'sale_return_in',
        'sale_return_release',
    ];

    private const SOLD = ['sale_out'];

    public const REASON_INTERVAL = 'interval';
    public const REASON_HALF_LIFE = 'half_life';
    public const REASON_AFTER_FAILURE = 'after_failure';

    private static function q(mixed $value): string
    {
        return number_format((float) $value, 3, '.', '');
    }

    /**
     * Due status for one item, or null when the store holds no stock level for it.
     */
    public function forItem(int $storeId, int $stockItemId): ?array
    {
        return $this->forStore($storeId, $stockItemId)[$stockItemId] ?? null;
    }

    /**
     * Due status for every stock level in the store, keyed by stock_item_id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forStore(int $storeId, ?int $stockItemId = null): array
    {
        $tz = StoreBusinessDay::timezone();
        $today = CarbonImmutable::parse(StoreBusinessDay::today(), $tz)->startOfDay();

        $intervalDays = max(1, (int) config('stores.audit_interval_days', 14));
        $afterFailureDays = max(0, (int) config('stores.audit_after_failure_days', 3));
        $ratio = number_format((float) config('stores.audit_half_life_ratio', 0.5), 4, '.', '');

        $clock = config('stores.audit_clock_start_date');
        $clockDate = $clock ? CarbonImmutable::parse((string) $clock, $tz)->startOfDay() : null;

        $levels = DB::table('stock_levels')
            ->where('store_id', $storeId)
            ->when($stockItemId, fn ($q) => $q->where('stock_item_id', $stockItemId))
            ->get(['stock_item_id', 'quantity', 'created_at']);

        if ($levels->isEmpty()) {
            return [];
        }

        // Latest audit per item (audits are append-only, so the highest id is the latest).
        $latestIds = fn () => DB::table('stock_audits')
            ->where('store_id', $storeId)
            ->when($stockItemId, fn ($q) => $q->where('stock_item_id', $stockItemId))
            ->selectRaw('stock_item_id, MAX(id) AS audit_id')
            ->groupBy('stock_item_id');

        $audits = DB::table('stock_audits as a')
            ->joinSub($latestIds(), 'li', fn ($join) => $join->on('li.audit_id', '=', 'a.id'))
            ->get(['a.id', 'a.stock_item_id', 'a.expected_quantity', 'a.result', 'a.business_date'])
            ->keyBy('stock_item_id');

        // Added and sold quantities since each item's latest audit (everything if never audited).
        $movements = [];

        $rows = DB::table('stock_movements as m')
            ->leftJoinSub($latestIds(), 'li', fn ($join) => $join->on('li.stock_item_id', '=', 'm.stock_item_id'))
            ->leftJoin('stock_audits as a', 'a.id', '=', 'li.audit_id')
            ->where('m.store_id', $storeId)
            ->when($stockItemId, fn ($q) => $q->where('m.stock_item_id', $stockItemId))
            ->whereIn('m.type', array_merge(self::ADDITIONS, self::SOLD))
            ->where(function ($q) {
                $q->whereNull('a.id')->orWhereColumn('m.created_at', '>', 'a.audited_at');
            })
            ->groupBy('m.stock_item_id', 'm.type')
            ->selectRaw('m.stock_item_id, m.type, SUM(m.quantity) AS qty')
            ->get();

        foreach ($rows as $row) {
            $key = in_array($row->type, self::SOLD, true) ? 'sold' : 'added';
            $movements[$row->stock_item_id][$key] = bcadd(
                $movements[$row->stock_item_id][$key] ?? '0.000',
                self::q($row->qty),
                3
            );
        }

        $result = [];

        foreach ($levels as $level) {
            $id = (int) $level->stock_item_id;
            $audit = $audits->get($id);

            $added = $movements[$id]['added'] ?? '0.000';
            $sold = $movements[$id]['sold'] ?? '0.000';
            $balance = self::q($level->quantity);

            $base = bcadd($audit ? self::q($audit->expected_quantity) : '0.000', $added, 3);
            $soldRatio = bccomp($base, '0', 3) === 1 ? bcdiv($sold, $base, 4) : '0.0000';

            $entry = [
                'stock_item_id' => $id,
                'due' => false,
                'reasons' => [],
                'last_audit_id' => $audit ? (int) $audit->id : null,
                'last_audit_date' => $audit ? substr((string) $audit->business_date, 0, 10) : null,
                'last_result' => $audit?->result,
                'balance' => $balance,
                'base_quantity' => $base,
                'sold_since' => $sold,
                'sold_ratio' => $soldRatio,
                'due_on' => null,
            ];

            // Nothing to count: no available stock and nothing added since the last audit.
            if (bccomp($balance, '0', 3) <= 0 && bccomp($added, '0', 3) === 0) {
                $result[$id] = $entry;

                continue;
            }

            // Interval clock.
            if ($audit) {
                $start = CarbonImmutable::parse(substr((string) $audit->business_date, 0, 10), $tz)->startOfDay();
            } else {
                $start = $level->created_at
                    ? CarbonImmutable::parse((string) $level->created_at, 'UTC')->setTimezone($tz)->startOfDay()
                    : $today;

                if ($clockDate && $clockDate->greaterThan($start)) {
                    $start = $clockDate;
                }
            }

            $intervalDueOn = $start->addDays($intervalDays);
            $dueOn = $intervalDueOn;
            $reasons = [];

            if ($today->greaterThanOrEqualTo($intervalDueOn)) {
                $reasons[] = self::REASON_INTERVAL;
            }

            // Half-life.
            if (bccomp($sold, '0', 3) === 1 && bccomp($base, '0', 3) === 1) {
                $threshold = bcmul($base, $ratio, 6);

                if (bccomp($sold, $threshold, 6) >= 0) {
                    $reasons[] = self::REASON_HALF_LIFE;
                }
            }

            // Re-audit after a failure.
            if ($audit && $audit->result === 'fail') {
                $failureDueOn = $start->addDays($afterFailureDays);

                if ($failureDueOn->lessThan($dueOn)) {
                    $dueOn = $failureDueOn;
                }

                if ($today->greaterThanOrEqualTo($failureDueOn)) {
                    $reasons[] = self::REASON_AFTER_FAILURE;
                }
            }

            $entry['reasons'] = $reasons;
            $entry['due'] = $reasons !== [];
            $entry['due_on'] = $dueOn->toDateString();

            $result[$id] = $entry;
        }

        return $result;
    }
}
