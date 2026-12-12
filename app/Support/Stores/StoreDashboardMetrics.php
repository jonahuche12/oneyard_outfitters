<?php

namespace App\Support\Stores;

use App\Models\Store;
use App\Models\StoreExpense;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Read-only store dashboard calculations.
 *
 * Timestamps are stored in UTC; business days are Africa/Lagos. The period is
 * converted to a UTC range once, and per-day grouping is done in PHP so the
 * queries work on both MySQL and SQLite.
 */
class StoreDashboardMetrics
{
    private const MAX_DAYS = 400;

    private string $tz;
    private string $fromDate;
    private string $toDate;
    private string $fromUtc;
    private string $toUtc;

    public function __construct(private readonly Store $store, string $from, string $to)
    {
        $this->tz = self::timezone();

        $start = Carbon::createFromFormat('Y-m-d', $from, $this->tz)->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $to, $this->tz)->endOfDay();

        if ($start->gt($end)) {
            throw new InvalidArgumentException('The start date must be on or before the end date.');
        }

        if ($start->diffInDays($end) > self::MAX_DAYS) {
            throw new InvalidArgumentException('The reporting period cannot exceed '.self::MAX_DAYS.' days.');
        }

        $this->fromDate = $start->toDateString();
        $this->toDate = $end->toDateString();
        $this->fromUtc = $start->copy()->utc()->format('Y-m-d H:i:s');
        $this->toUtc = $end->copy()->utc()->format('Y-m-d H:i:s');
    }

    public static function timezone(): string
    {
        return (string) config('stores.timezone', 'Africa/Lagos');
    }

    public static function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private static function quantity(mixed $value): string
    {
        return number_format((float) $value, 3, '.', '');
    }

    private function lagosDate(string $utcDateTime): string
    {
        return Carbon::parse($utcDateTime, 'UTC')->setTimezone($this->tz)->toDateString();
    }

    /** @return array<string, string> every Lagos date in the period mapped to 0.00 */
    private function emptyDays(): array
    {
        $days = [];
        $day = Carbon::createFromFormat('Y-m-d', $this->fromDate, $this->tz);
        $last = Carbon::createFromFormat('Y-m-d', $this->toDate, $this->tz);

        while ($day->lte($last)) {
            $days[$day->toDateString()] = '0.00';
            $day->addDay();
        }

        return $days;
    }

    private function periodSales()
    {
        return DB::table('stock_sales')
            ->where('store_id', $this->store->id)
            ->whereBetween('sold_at', [$this->fromUtc, $this->toUtc]);
    }

    private function sortDescending(array $amounts): array
    {
        uasort($amounts, fn ($a, $b) => bccomp($b, $a, 2));

        return $amounts;
    }

    public function performance(): array
    {
        $sales = $this->periodSales()->get(['id', 'total_amount', 'sold_at']);

        $revenue = '0.00';
        $revenueByDay = $this->emptyDays();

        foreach ($sales as $sale) {
            $amount = self::money($sale->total_amount);
            $revenue = bcadd($revenue, $amount, 2);
            $day = $this->lagosDate($sale->sold_at);
            $revenueByDay[$day] = bcadd($revenueByDay[$day] ?? '0.00', $amount, 2);
        }

        $transactions = $sales->count();
        $averageSale = $transactions > 0
            ? bcdiv($revenue, (string) $transactions, 2)
            : '0.00';

        $collections = '0.00';
        $tips = '0.00';
        $collectionsByDay = $this->emptyDays();
        $collectionsByMethod = [];

        $payments = DB::table('stock_sale_payments as p')
            ->join('stock_sales as s', 's.id', '=', 'p.stock_sale_id')
            ->where('s.store_id', $this->store->id)
            ->whereBetween('p.paid_at', [$this->fromUtc, $this->toUtc])
            ->get(['p.amount', 'p.tip_amount', 'p.payment_method', 'p.paid_at']);

        foreach ($payments as $payment) {
            $amount = self::money($payment->amount);
            $collections = bcadd($collections, $amount, 2);
            $tips = bcadd($tips, self::money($payment->tip_amount), 2);

            $day = $this->lagosDate($payment->paid_at);
            $collectionsByDay[$day] = bcadd($collectionsByDay[$day] ?? '0.00', $amount, 2);

            $method = (string) $payment->payment_method;
            $collectionsByMethod[$method] = bcadd($collectionsByMethod[$method] ?? '0.00', $amount, 2);
        }

        $unitRows = DB::table('stock_sale_items as i')
            ->join('stock_sales as s', 's.id', '=', 'i.stock_sale_id')
            ->join('stock_items as it', 'it.id', '=', 'i.stock_item_id')
            ->where('s.store_id', $this->store->id)
            ->whereBetween('s.sold_at', [$this->fromUtc, $this->toUtc])
            ->groupBy('it.unit')
            ->selectRaw('it.unit AS unit')
            ->selectRaw('SUM(i.quantity) AS quantity')
            ->selectRaw('SUM(i.line_total) AS revenue')
            ->selectRaw('SUM(i.line_cost_snapshot) AS cost')
            ->selectRaw('SUM(CASE WHEN i.line_cost_snapshot IS NULL THEN 0 ELSE i.line_total END) AS costed_revenue')
            ->selectRaw('SUM(CASE WHEN i.line_cost_snapshot IS NULL THEN 1 ELSE 0 END) AS uncosted_lines')
            ->get();

        $unitsByType = [];
        $totalCost = '0.00';
        $totalCostedRevenue = '0.00';
        $uncostedLines = 0;

        foreach ($unitRows as $row) {
            $cost = self::money($row->cost);
            $costedRevenue = self::money($row->costed_revenue);

            $totalCost = bcadd($totalCost, $cost, 2);
            $totalCostedRevenue = bcadd($totalCostedRevenue, $costedRevenue, 2);
            $uncostedLines += (int) $row->uncosted_lines;

            $unitsByType[] = [
                'unit' => $row->unit ?: 'unspecified',
                'quantity' => self::quantity($row->quantity),
                'revenue' => self::money($row->revenue),
                'cost' => $cost,
                'margin' => bcsub($costedRevenue, $cost, 2),
                'uncosted_lines' => (int) $row->uncosted_lines,
            ];
        }

        $returnsValue = '0.00';
        $returnsCost = '0.00';
        $returnRows = DB::table('stock_sale_returns as r')
            ->join('stock_items as it', 'it.id', '=', 'r.stock_item_id')
            ->where('r.store_id', $this->store->id)
            ->whereBetween('r.created_at', [$this->fromUtc, $this->toUtc])
            ->get(['r.created_at', 'r.return_value', 'r.quantity', 'r.unit_cost', 'it.unit']);

        foreach ($returnRows as $ret) {
            $value = self::money($ret->return_value);
            $cost = bcround(bcmul((string) $ret->quantity, (string) $ret->unit_cost, 8), 2);
            $revenue = bcsub($revenue, $value, 2);
            $day = $this->lagosDate($ret->created_at);
            $revenueByDay[$day] = bcsub($revenueByDay[$day] ?? '0.00', $value, 2);
            $totalCostedRevenue = bcsub($totalCostedRevenue, $value, 2);
            $totalCost = bcsub($totalCost, $cost, 2);
            $returnsValue = bcadd($returnsValue, $value, 2);
            $returnsCost = bcadd($returnsCost, $cost, 2);

            $unitName = $ret->unit ?: 'unspecified';
            foreach ($unitsByType as &$unitRow) {
                if ($unitRow['unit'] === $unitName) {
                    $unitRow['quantity'] = bcsub($unitRow['quantity'], self::quantity($ret->quantity), 3);
                    $unitRow['revenue'] = bcsub($unitRow['revenue'], $value, 2);
                    $unitRow['cost'] = bcsub($unitRow['cost'], $cost, 2);
                    $unitRow['margin'] = bcsub($unitRow['margin'], bcsub($value, $cost, 2), 2);
                    break;
                }
            }
            unset($unitRow);
        }

        $grossMargin = bcsub($totalCostedRevenue, $totalCost, 2);
        $marginPercent = bccomp($totalCostedRevenue, '0', 2) > 0
            ? round(((float) $grossMargin / (float) $totalCostedRevenue) * 100, 1)
            : null;

        return [
            'revenue' => $revenue,
            'transactions' => $transactions,
            'average_sale' => $averageSale,
            'collections' => $collections,
            'tips' => $tips,
            'collections_by_method' => $this->sortDescending($collectionsByMethod),
            'revenue_by_day' => $revenueByDay,
            'collections_by_day' => $collectionsByDay,
            'units_by_type' => $unitsByType,
            'cost_of_goods_sold' => $totalCost,
            'gross_margin' => $grossMargin,
            'margin_percent' => $marginPercent,
            'uncosted_lines' => $uncostedLines,
            'returns_value' => $returnsValue,
            'returns_cost' => $returnsCost,
            'receivables' => $this->receivables(),
            'expenses' => $this->expenses(),
            'top_items' => $this->topItems(),
        ];
    }

    /** Current unpaid sale balances for the store (not limited to the period). Tips never reduce a balance. */
    public function receivables(): array
    {
        $applied = StoreSaleBalance::appliedBySale($this->store->id);

        $paid = DB::table('stock_sale_payments as p')
            ->join('stock_sales as s', 's.id', '=', 'p.stock_sale_id')
            ->where('s.store_id', $this->store->id)
            ->groupBy('p.stock_sale_id')
            ->selectRaw('p.stock_sale_id AS sale_id, SUM(p.amount) AS paid')
            ->pluck('paid', 'sale_id');

        $today = Carbon::now($this->tz)->startOfDay();

        $buckets = [
            ['label' => '0 to 7 days', 'max' => 7, 'amount' => '0.00', 'count' => 0],
            ['label' => '8 to 30 days', 'max' => 30, 'amount' => '0.00', 'count' => 0],
            ['label' => 'Over 30 days', 'max' => PHP_INT_MAX, 'amount' => '0.00', 'count' => 0],
        ];

        $total = '0.00';
        $count = 0;

        $sales = DB::table('stock_sales')
            ->where('store_id', $this->store->id)
            ->orderBy('id')
            ->get(['id', 'total_amount', 'sold_at']);

        foreach ($sales as $sale) {
            $balance = bcsub(
                self::money($sale->total_amount),
                bcadd(self::money($paid[$sale->id] ?? 0), self::money($applied[$sale->id] ?? 0), 2),
                2
            );

            if (bccomp($balance, '0', 2) <= 0) {
                continue;
            }

            $age = (int) floor(abs(
                Carbon::parse($sale->sold_at, 'UTC')
                    ->setTimezone($this->tz)
                    ->startOfDay()
                    ->diffInDays($today)
            ));

            foreach ($buckets as $index => $bucket) {
                if ($age <= $bucket['max']) {
                    $buckets[$index]['amount'] = bcadd($bucket['amount'], $balance, 2);
                    $buckets[$index]['count']++;
                    break;
                }
            }

            $total = bcadd($total, $balance, 2);
            $count++;
        }

        return [
            'total' => $total,
            'count' => $count,
            'buckets' => array_map(
                fn ($b) => ['label' => $b['label'], 'amount' => $b['amount'], 'count' => $b['count']],
                $buckets
            ),
        ];
    }

    /** Expenses by the business date of their daily cash record. */
    public function expenses(): array
    {
        $rows = DB::table('store_expenses as e')
            ->join('store_daily_cash_records as r', 'r.id', '=', 'e.store_daily_cash_record_id')
            ->where('e.store_id', $this->store->id)
            ->whereDate('r.business_date', '>=', $this->fromDate)
            ->whereDate('r.business_date', '<=', $this->toDate)
            ->get(['e.category', 'e.payment_method', 'e.amount']);

        $total = '0.00';
        $goods = '0.00';
        $debt = '0.00';
        $nonOperating = '0.00';
        $byCategory = [];
        $byMethod = [];

        foreach ($rows as $row) {
            $amount = self::money($row->amount);
            $total = bcadd($total, $amount, 2);

            if (in_array($row->category, StoreExpense::NON_OPERATING_CATEGORIES, true)) {
                $nonOperating = bcadd($nonOperating, $amount, 2);
            }

            if ($row->category === StoreExpense::CATEGORY_GOODS_PURCHASE) {
                $goods = bcadd($goods, $amount, 2);
            } elseif ($row->category === StoreExpense::CATEGORY_DEBT_REPAYMENT) {
                $debt = bcadd($debt, $amount, 2);
            }

            $byCategory[$row->category] = bcadd($byCategory[$row->category] ?? '0.00', $amount, 2);
            $byMethod[$row->payment_method] = bcadd($byMethod[$row->payment_method] ?? '0.00', $amount, 2);
        }

        return [
            'total' => $total,
            'operating' => bcsub($total, $nonOperating, 2),
            'goods_purchase' => $goods,
            'debt_repayment' => $debt,
            'by_category' => $this->sortDescending($byCategory),
            'by_method' => $this->sortDescending($byMethod),
        ];
    }

    /** Top items by revenue (quantities of different units are never ranked against each other). */
    public function topItems(int $limit = 10): array
    {
        $storeId = $this->store->id;

        return DB::table('stock_sale_items as i')
            ->join('stock_sales as s', 's.id', '=', 'i.stock_sale_id')
            ->join('stock_items as it', 'it.id', '=', 'i.stock_item_id')
            ->leftJoin('stock_levels as l', function ($join) use ($storeId) {
                $join->on('l.stock_item_id', '=', 'it.id')
                    ->where('l.store_id', '=', $storeId);
            })
            ->where('s.store_id', $storeId)
            ->whereBetween('s.sold_at', [$this->fromUtc, $this->toUtc])
            ->groupBy('it.id', 'it.description', 'it.category', 'it.unit')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->selectRaw('it.id AS id, it.description AS description, it.category AS category, it.unit AS unit')
            ->selectRaw('SUM(i.quantity) AS quantity')
            ->selectRaw('SUM(i.line_total) AS revenue')
            ->selectRaw('SUM(i.line_cost_snapshot) AS cost')
            ->selectRaw('MAX(l.quantity) AS available')
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'description' => $r->description,
                'category' => $r->category ?: 'Uncategorised',
                'unit' => $r->unit,
                'quantity' => self::quantity($r->quantity),
                'revenue' => self::money($r->revenue),
                'average_price' => (float) $r->quantity > 0
                    ? bcdiv(self::money($r->revenue), self::quantity($r->quantity), 2)
                    : '0.00',
                'cost' => $r->cost === null ? null : self::money($r->cost),
                'available' => $r->available === null ? null : self::quantity($r->available),
            ])
            ->all();
    }

    private const MOVEMENT_LABELS = [
        'opening_stock' => ['Opening stock', 'in'],
        'manual_addition' => ['Stock added', 'in'],
        'intake' => ['Supplier intake', 'in'],
        'processing_in' => ['Processing output', 'in'],
        'processing_out' => ['Used in processing', 'out'],
        'consignment_in' => ['Received into quarantine', 'hold'],
        'consignment_release' => ['Released to stock', 'in'],
        'consignment_out' => ['Sent to another store', 'out'],
        'consignment_shortage' => ['Shortage', 'out'],
        'consignment_write_off' => ['Written off', 'out'],
        'consignment_return_out' => ['Returned out', 'out'],
        'consignment_return_in' => ['Return received', 'in'],
        'sale_out' => ['Sold', 'out'],
        'sale_return_in' => ['Returned by customer', 'in'],
        'sale_return_quarantine' => ['Returned damaged (quarantined)', 'hold'],
        'sale_return_release' => ['Returned stock released to sale', 'in'],
        'sale_return_write_off' => ['Returned stock written off', 'out'],
    ];

    private function localTime(string $utc): string
    {
        return Carbon::parse($utc, 'UTC')->setTimezone($this->tz)->format('d M, h:i A');
    }

    /** Current stock position at cost. stock_levels.quantity is AVAILABLE stock; quarantine is separate. */
    public function inventory(): array
    {
        $rows = DB::table('stock_levels as l')
            ->join('stock_items as it', 'it.id', '=', 'l.stock_item_id')
            ->where('l.store_id', $this->store->id)
            ->get(['l.quantity', 'l.quantity_quarantined', 'l.inventory_value', 'l.quarantine_value', 'it.unit', 'it.category']);

        $value = '0.00';
        $quarantineValue = '0.00';
        $byUnit = [];
        $byCategory = [];
        $outOfStock = 0;

        foreach ($rows as $row) {
            $value = bcadd($value, self::money($row->inventory_value), 2);
            $quarantineValue = bcadd($quarantineValue, self::money($row->quarantine_value), 2);

            $unit = $row->unit ?: 'unspecified';
            $byUnit[$unit]['available'] = bcadd($byUnit[$unit]['available'] ?? '0.000', self::quantity($row->quantity), 3);
            $byUnit[$unit]['quarantined'] = bcadd($byUnit[$unit]['quarantined'] ?? '0.000', self::quantity($row->quantity_quarantined), 3);

            $category = $row->category ?: 'Uncategorised';
            $byCategory[$category] = bcadd($byCategory[$category] ?? '0.00', self::money($row->inventory_value), 2);

            if (bccomp(self::quantity($row->quantity), '0', 3) <= 0) {
                $outOfStock++;
            }
        }

        return [
            'value' => $value,
            'quarantine_value' => $quarantineValue,
            'items' => $rows->count(),
            'out_of_stock' => $outOfStock,
            'by_unit' => $byUnit,
            'by_category' => $this->sortDescending($byCategory),
        ];
    }

    /** Latest activity in the period, with times shown in Lagos. */
    public function recent(int $limit = 8): array
    {
        $sales = $this->periodSales()
            ->orderByDesc('sold_at')->orderByDesc('id')->limit($limit)
            ->get(['sale_number', 'customer_name', 'total_amount', 'sold_at'])
            ->map(fn ($r) => [
                'number' => $r->sale_number,
                'customer' => $r->customer_name ?: 'Walk-in customer',
                'amount' => self::money($r->total_amount),
                'at' => $this->localTime($r->sold_at),
            ])->all();

        $payments = DB::table('stock_sale_payments as p')
            ->join('stock_sales as s', 's.id', '=', 'p.stock_sale_id')
            ->where('s.store_id', $this->store->id)
            ->whereBetween('p.paid_at', [$this->fromUtc, $this->toUtc])
            ->orderByDesc('p.paid_at')->orderByDesc('p.id')->limit($limit)
            ->get(['s.sale_number', 'p.amount', 'p.tip_amount', 'p.payment_method', 'p.paid_at'])
            ->map(fn ($r) => [
                'number' => $r->sale_number,
                'amount' => self::money($r->amount),
                'tip' => self::money($r->tip_amount),
                'method' => $r->payment_method,
                'at' => $this->localTime($r->paid_at),
            ])->all();

        $expenses = DB::table('store_expenses as e')
            ->join('store_daily_cash_records as r', 'r.id', '=', 'e.store_daily_cash_record_id')
            ->where('e.store_id', $this->store->id)
            ->whereDate('r.business_date', '>=', $this->fromDate)
            ->whereDate('r.business_date', '<=', $this->toDate)
            ->orderByDesc('r.business_date')->orderByDesc('e.id')->limit($limit)
            ->get(['e.description', 'e.category', 'e.amount', 'r.business_date'])
            ->map(fn ($r) => [
                'description' => $r->description,
                'category' => $r->category,
                'amount' => self::money($r->amount),
                'date' => Carbon::parse($r->business_date)->format('d M Y'),
            ])->all();

        $movements = DB::table('stock_movements as m')
            ->join('stock_items as it', 'it.id', '=', 'm.stock_item_id')
            ->where('m.store_id', $this->store->id)
            ->whereBetween('m.created_at', [$this->fromUtc, $this->toUtc])
            ->orderByDesc('m.id')->limit($limit + 2)
            ->get(['it.description', 'it.unit', 'm.type', 'm.quantity', 'm.created_at'])
            ->map(function ($r) {
                [$label, $direction] = self::MOVEMENT_LABELS[$r->type] ?? [str_replace('_', ' ', ucfirst($r->type)), 'hold'];

                return [
                    'item' => $r->description,
                    'unit' => $r->unit,
                    'label' => $label,
                    'direction' => $direction,
                    'quantity' => self::quantity($r->quantity),
                    'at' => $this->localTime($r->created_at),
                ];
            })->all();

        return compact('sales', 'payments', 'expenses', 'movements');
    }
}
