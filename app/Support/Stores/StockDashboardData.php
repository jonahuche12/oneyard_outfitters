<?php

namespace App\Support\Stores;

use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Read-only chart payloads for the stock page. Units are never mixed:
 * quantity charts are per unit; movement mix counts movements, not quantities.
 */
class StockDashboardData
{
    private const MAX_ITEMS = 15;

    public static function forStore(Store $store, ?string $unit = null): array
    {
        $units = DB::table('stock_levels as l')
            ->join('stock_items as i', 'i.id', '=', 'l.stock_item_id')
            ->where('l.store_id', $store->id)
            ->where('l.quantity', '>', 0)
            ->distinct()->orderBy('i.unit')->pluck('i.unit')->all();

        $unit = in_array($unit, $units, true) ? $unit : ($units[0] ?? null);

        return [
            'units' => $units,
            'unit' => $unit,
            'available' => $unit ? self::available($store, $unit) : null,
            'movements' => self::movementMix($store),
        ];
    }

    private static function available(Store $store, string $unit): ?array
    {
        $rows = DB::table('stock_levels as l')
            ->join('stock_items as i', 'i.id', '=', 'l.stock_item_id')
            ->where('l.store_id', $store->id)
            ->where('i.unit', $unit)
            ->where('l.quantity', '>', 0)
            ->orderByDesc('l.quantity')
            ->get(['i.name', 'l.quantity']);

        if ($rows->isEmpty()) {
            return null;
        }

        $top = $rows->take(self::MAX_ITEMS);
        $labels = $top->pluck('name')->map(fn ($n) => Str::limit($n, 28))->all();
        $data = $top->map(fn ($r) => (float) $r->quantity)->all();

        if ($rows->count() > self::MAX_ITEMS) {
            $labels[] = 'Others';
            $data[] = (float) $rows->slice(self::MAX_ITEMS)->sum('quantity');
        }

        return [
            'type' => 'bar',
            'horizontal' => true,
            'format' => 'quantity',
            'labels' => $labels,
            'datasets' => [['label' => 'Available ('.$unit.')', 'data' => $data]],
        ];
    }

    private static function movementMix(Store $store): ?array
    {
        $mix = DB::table('stock_movements')
            ->where('store_id', $store->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('type, COUNT(*) AS n')
            ->groupBy('type')->orderByDesc('n')->pluck('n', 'type');

        if ($mix->isEmpty()) {
            return null;
        }

        return [
            'type' => 'bar',
            'horizontal' => true,
            'format' => 'quantity',
            'labels' => $mix->keys()->map(fn ($t) => Str::headline($t))->all(),
            'datasets' => [['label' => 'Movements, last 30 days', 'data' => $mix->values()->map(fn ($n) => (int) $n)->all()]],
        ];
    }
}
