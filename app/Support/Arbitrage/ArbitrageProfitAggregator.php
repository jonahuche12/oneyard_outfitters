<?php

namespace App\Support\Arbitrage;

use App\Models\Store;
use Closure;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Read-only: adds up every store's net profit for a complete arbitrage cycle.
 * Stores with a loss reduce the total. The pool is rate x total when the total
 * is above zero, otherwise nothing. Writes nothing.
 *
 * $resolver (store, from, to) => array lets tests supply profits without sales
 * fixtures; by default StoreNetProfit::forRange is used.
 */
class ArbitrageProfitAggregator
{
    public function __construct(private readonly array $cycle, private readonly ?Closure $resolver = null)
    {
        if (! ($cycle['ready'] ?? false)) {
            throw new InvalidArgumentException('The cycle is not complete.');
        }
    }

    public function calculate(): array
    {
        $from = $this->cycle['from'];
        $to = $this->cycle['to'];

        $closedDays = DB::table('store_daily_cash_records')
            ->whereDate('business_date', '>=', $from)
            ->whereDate('business_date', '<=', $to)
            ->whereNotNull('closed_by')
            ->whereNotNull('closing_cash')
            ->whereNotNull('closing_bank')
            ->groupBy('store_id')
            ->orderBy('store_id')
            ->selectRaw('store_id, COUNT(*) AS closed_days')
            ->get();

        $stores = Store::query()
            ->whereIn('id', $closedDays->pluck('store_id')->all())
            ->get()
            ->keyBy('id');

        $rows = [];
        $total = '0.00';

        foreach ($closedDays as $entry) {
            $store = $stores[$entry->store_id];

            $profit = $this->resolver
                ? ($this->resolver)($store, $from, $to)
                : StoreNetProfit::forRange($store, $from, $to);

            $rows[] = [
                'store_id' => (int) $store->id,
                'store_name' => $store->name,
                'closed_days' => (int) $entry->closed_days,
                'revenue' => $profit['revenue'],
                'collections' => $profit['collections'],
                'collected_margin' => $profit['collected_margin'],
                'operating_expenses' => $profit['operating_expenses'],
                'net_profit' => $profit['net_profit'],
            ];

            $total = bcadd($total, $profit['net_profit'], 2);
        }

        $rate = number_format((float) config('arbitrage.pool_rate', 0.05), 4, '.', '');

        $pool = bccomp($total, '0', 2) > 0
            ? StoreNetProfit::round(bcmul($total, $rate, 6), 2)
            : '0.00';

        $holds = $this->cycle['unclosed_in_span'] !== [] ? ['unclosed_days_in_cycle'] : [];

        return [
            'cycle_number' => $this->cycle['cycle_number'],
            'from' => $from,
            'to' => $to,
            'days' => $this->cycle['days'],
            'stores' => $rows,
            'total_net_profit' => $total,
            'rate' => $rate,
            'pool_amount' => $pool,
            'hold_reasons' => $holds,
            'unclosed_in_span' => $this->cycle['unclosed_in_span'],
        ];
    }
}
