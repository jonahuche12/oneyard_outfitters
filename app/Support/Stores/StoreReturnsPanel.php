<?php

namespace App\Support\Stores;

use App\Models\StockSaleReturn;
use App\Models\Store;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Read-only data for the quick-return dialog and the recent returns list. */
class StoreReturnsPanel
{
    /** @return array{items: Collection, returns: Collection, disposable: Collection, isCoordinator: bool} */
    public static function forStore(Store $store): array
    {
        $items = DB::table('stock_levels')
            ->join('stock_items', 'stock_items.id', '=', 'stock_levels.stock_item_id')
            ->where('stock_levels.store_id', $store->id)
            ->orderBy('stock_items.name')
            ->get(['stock_items.id', 'stock_items.name']);

        $returns = StockSaleReturn::query()
            ->where('store_id', $store->id)
            ->with('stockItem')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $sum = fn (string $type) => DB::table('stock_movements')
            ->where('store_id', $store->id)->where('type', $type)
            ->groupBy('stock_item_id')->selectRaw('stock_item_id, sum(quantity) as q')
            ->pluck('q', 'stock_item_id');
        $in = $sum(\App\Models\StockMovement::TYPE_SALE_RETURN_QUARANTINE);
        $rel = $sum(\App\Models\StockMovement::TYPE_SALE_RETURN_RELEASE);
        $off = $sum(\App\Models\StockMovement::TYPE_SALE_RETURN_WRITE_OFF);

        $disposable = DB::table('stock_levels')
            ->join('stock_items', 'stock_items.id', '=', 'stock_levels.stock_item_id')
            ->where('stock_levels.store_id', $store->id)
            ->where('stock_levels.quantity_quarantined', '>', 0)
            ->orderBy('stock_items.name')
            ->get(['stock_items.id', 'stock_items.name', 'stock_levels.quantity_quarantined'])
            ->map(function ($row) use ($in, $rel, $off) {
                $left = bcsub(bcsub(number_format((float) ($in[$row->id] ?? 0), 3, '.', ''), number_format((float) ($rel[$row->id] ?? 0), 3, '.', ''), 3), number_format((float) ($off[$row->id] ?? 0), 3, '.', ''), 3);
                $row->disposable = bccomp($left, (string) $row->quantity_quarantined, 3) > 0 ? number_format((float) $row->quantity_quarantined, 3, '.', '') : $left;
                return $row;
            })
            ->filter(fn ($row) => bccomp($row->disposable, '0', 3) > 0)
            ->values();

        $uid = auth()->id();
        $isCoordinator = $uid && \App\Models\StoreStaff::query()->active()
            ->where('user_id', $uid)->where('store_id', $store->id)
            ->where('role', \App\Models\StoreStaff::ROLE_COORDINATOR)->exists();

        return ['items' => $items, 'returns' => $returns, 'disposable' => $disposable, 'isCoordinator' => (bool) $isCoordinator];
    }
}
