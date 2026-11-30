<?php

namespace App\Support\Stores;

use App\Models\StockItem;
use App\Models\StockLevel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Read-only chart payloads for one item at one store. */
class StockItemChartData
{
    public static function for(StockItem $item, StockLevel $level): array
    {
        $storeId = $level->store_id;

        $mix = DB::table('stock_movements')
            ->where('store_id', $storeId)->where('stock_item_id', $item->id)
            ->selectRaw('type, SUM(quantity) AS qty')->groupBy('type')
            ->orderByDesc('qty')->pluck('qty', 'type');

        $tz = StoreBusinessDay::timezone();
        $from = Carbon::now($tz)->subDays(29)->startOfDay();

        $sold = DB::table('stock_movements')
            ->where('store_id', $storeId)->where('stock_item_id', $item->id)
            ->where('type', 'sale_out')
            ->where('created_at', '>=', $from->copy()->utc())
            ->get(['quantity', 'created_at'])
            ->groupBy(fn ($m) => Carbon::parse($m->created_at, 'UTC')->setTimezone($tz)->format('Y-m-d'))
            ->map(fn ($rows) => (float) $rows->sum('quantity'));

        $days = [];
        for ($d = $from->copy(); $d->lte(Carbon::now($tz)); $d->addDay()) {
            $days[$d->format('Y-m-d')] = $sold[$d->format('Y-m-d')] ?? 0.0;
        }

        $available = (float) $level->quantity;
        $quarantined = (float) ($level->quantity_quarantined ?? 0);

        return [
            'mix' => $mix->isEmpty() ? null : [
                'type' => 'bar', 'horizontal' => true, 'format' => 'quantity',
                'labels' => $mix->keys()->map(fn ($t) => Str::headline($t))->all(),
                'datasets' => [['label' => 'Quantity ('.$item->unit.')', 'data' => $mix->values()->map(fn ($q) => (float) $q)->all()]],
            ],
            'sold' => array_sum($days) > 0 ? [
                'type' => 'bar', 'horizontal' => false, 'format' => 'quantity',
                'labels' => array_map(fn ($k) => Carbon::parse($k)->format('d M'), array_keys($days)),
                'datasets' => [['label' => 'Sold ('.$item->unit.')', 'data' => array_values($days), 'color' => '#e11d48']],
            ] : null,
            'split' => ($available + $quarantined) > 0 ? [
                'type' => 'doughnut', 'format' => 'quantity',
                'labels' => ['Available', 'Quarantined'],
                'datasets' => [['label' => $item->unit, 'data' => [$available, $quarantined], 'colors' => ['#059669', '#f59e0b']]],
            ] : null,
        ];
    }
}
