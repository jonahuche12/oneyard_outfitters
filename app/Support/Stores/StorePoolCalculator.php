<?php

namespace App\Support\Stores;

use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Read-only pool calculation for a complete cycle (from StorePoolCycleBuilder).
 *
 * pool = min(cap, rate x net profit) x performance factor
 * net profit = gross margin x collected share - operating expenses
 * Writes nothing; the result is what Step 4/5 will persist and freeze.
 *
 * Note: the performance() call also computes receivables and top items, which
 * the pool does not use. It runs once per cycle, so reuse beats duplication.
 */
class StorePoolCalculator
{
    private const W_SALES_DAYS = '0.40';
    private const W_COLLECTION = '0.30';
    private const W_REMITTANCE = '0.20';
    private const W_STOCK = '0.10';

    private string $tz;

    public function __construct(private readonly Store $store, private readonly array $cycle)
    {
        if (! ($cycle['ready'] ?? false)) {
            throw new InvalidArgumentException('The cycle is not complete.');
        }

        $this->tz = StoreDashboardMetrics::timezone();
    }

    private static function round(string $value, int $scale): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';

        return bccomp($value, '0', 8) < 0
            ? bcsub($value, $half, $scale)
            : bcadd($value, $half, $scale);
    }

    private static function min(string $a, string $b): string
    {
        return bccomp($a, $b, 6) <= 0 ? $a : $b;
    }

    public function calculate(): array
    {
        $from = $this->cycle['from'];
        $to = $this->cycle['to'];
        $days = $this->cycle['days'];
        $count = count($days);

        $performance = (new StoreDashboardMetrics($this->store, $from, $to))->performance();

        $revenue = $performance['revenue'];
        $collections = $performance['collections'];
        $operating = $performance['expenses']['operating'];

        $collectionRatio = bccomp($revenue, '0', 2) > 0
            ? self::min('1', bcdiv($collections, $revenue, 6))
            : '0';

        $collectedMargin = self::round(bcmul($performance['gross_margin'], $collectionRatio, 6), 2);
        $netProfit = bcsub($collectedMargin, $operating, 2);

        $rate = number_format((float) config('stores.pool_rate', 0.05), 4, '.', '');
        $cap = number_format((float) config('stores.pool_cap', 15000), 2, '.', '');

        $capped = bccomp($netProfit, '0', 2) > 0
            ? self::min($cap, self::round(bcmul($netProfit, $rate, 6), 2))
            : '0.00';

        $salesDays = $this->activeSalesDays($days);
        $onTime = $this->onTimeRemittanceDays($days);
        $unexplained = (new StoreStockAccountability($this->store))->items()['unexplained_items'];
        $stockBalanced = $unexplained === 0;

        $salesShare = bcdiv((string) $salesDays, (string) $count, 6);
        $onTimeShare = bcdiv((string) $onTime, (string) $count, 6);

        $factor = self::round(
            bcadd(bcadd(bcadd(
                bcmul(self::W_SALES_DAYS, $salesShare, 6),
                bcmul(self::W_COLLECTION, $collectionRatio, 6), 6),
                bcmul(self::W_REMITTANCE, $onTimeShare, 6), 6),
                $stockBalanced ? self::W_STOCK : '0', 6),
            4
        );

        $pool = self::round(bcmul($capped, $factor, 6), 2);
        $reserveShare = number_format((float) config('stores.pool_reserve_share', 0.30), 4, '.', '');
        $reserve = self::round(bcmul($pool, $reserveShare, 6), 2);

        $remittance = (new StoreCashMetrics($this->store, $from, $to))->remittanceStatus();
        $holds = [];

        if ($unexplained > 0) {
            $holds[] = 'stock_variance';
        }
        if ($remittance['latest']['overdue'] ?? false) {
            $holds[] = 'remittance_overdue';
        }
        if ($this->cycle['unclosed_in_span'] !== []) {
            $holds[] = 'unclosed_days_in_cycle';
        }

        return [
            'cycle_number' => $this->cycle['cycle_number'],
            'from' => $from,
            'to' => $to,
            'revenue' => $revenue,
            'collections' => $collections,
            'collection_ratio' => self::round($collectionRatio, 4),
            'gross_margin' => $performance['gross_margin'],
            'uncosted_lines' => $performance['uncosted_lines'],
            'collected_margin' => $collectedMargin,
            'operating_expenses' => $operating,
            'net_profit' => $netProfit,
            'rate' => $rate,
            'cap' => $cap,
            'capped_amount' => $capped,
            'components' => [
                'active_sales_days' => $salesDays,
                'on_time_remittance_days' => $onTime,
                'cycle_days' => $count,
                'stock_balanced' => $stockBalanced,
                'stock_unexplained_items' => $unexplained,
            ],
            'performance_factor' => $factor,
            'pool_amount' => $pool,
            'reserve_amount' => $reserve,
            'staff_amount' => bcsub($pool, $reserve, 2),
            'hold_reasons' => $holds,
            'unclosed_in_span' => $this->cycle['unclosed_in_span'],
        ];
    }

    private function activeSalesDays(array $days): int
    {
        $cycleDates = array_column($days, 'business_date');

        $fromUtc = Carbon::createFromFormat('Y-m-d', min($cycleDates), $this->tz)
            ->startOfDay()->utc()->format('Y-m-d H:i:s');
        $toUtc = Carbon::createFromFormat('Y-m-d', max($cycleDates), $this->tz)
            ->endOfDay()->utc()->format('Y-m-d H:i:s');

        $dates = [];
        foreach (DB::table('stock_sales')
            ->where('store_id', $this->store->id)
            ->whereBetween('sold_at', [$fromUtc, $toUtc])
            ->pluck('sold_at') as $soldAt) {
            $dates[Carbon::parse($soldAt, 'UTC')->setTimezone($this->tz)->toDateString()] = true;
        }

        return count(array_intersect($cycleDates, array_keys($dates)));
    }

    /**
     * A day is on time when non-rejected remittances submitted by the end of
     * (business date + flag days - 1) cover its closing total. This matches
     * the overdue rule in StoreCashMetrics (overdue once days since close >= flag days).
     */
    private function onTimeRemittanceDays(array $days): int
    {
        $flagDays = max(1, (int) config('stores.remittance_flag_days', 2));

        $byRecord = [];
        foreach (DB::table('store_remittances')
            ->where('store_id', $this->store->id)
            ->whereIn('store_daily_cash_record_id', array_column($days, 'record_id'))
            ->where('status', '!=', 'rejected')
            ->get(['store_daily_cash_record_id', 'amount_cash', 'amount_bank', 'submitted_at']) as $row) {
            $byRecord[$row->store_daily_cash_record_id][] = $row;
        }

        $onTime = 0;

        foreach ($days as $day) {
            if (bccomp($day['closing_total'], '0', 2) <= 0) {
                $onTime++;
                continue;
            }

            $deadline = Carbon::createFromFormat('Y-m-d', $day['business_date'], $this->tz)
                ->addDays($flagDays - 1)->endOfDay();

            $covered = '0.00';
            foreach ($byRecord[$day['record_id']] ?? [] as $row) {
                if (Carbon::parse($row->submitted_at, 'UTC')->lte($deadline)) {
                    $covered = bcadd($covered, bcadd(
                        StoreDashboardMetrics::money($row->amount_cash),
                        StoreDashboardMetrics::money($row->amount_bank),
                        2
                    ), 2);
                }
            }

            if (bccomp($covered, $day['closing_total'], 2) >= 0) {
                $onTime++;
            }
        }

        return $onTime;
    }
}
