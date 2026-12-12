<?php

namespace App\Support\Stores;

use App\Models\Store;
use Illuminate\Support\Facades\DB;

/**
 * Per-item stock accountability from the append-only movement ledger.
 *
 * Movement quantities are stored unsigned; the direction is the type.
 * stock_levels.quantity is AVAILABLE stock (quarantine is held separately):
 *   available  = opening + added + released/returned-in - sold - sent out
 *   quarantine = consignment_in - released - shortage - written off
 * Every item is compared with its stock level; a non-zero difference means the
 * ledger and the level disagree and is shown, never netted away.
 */
class StoreStockAccountability
{
    private const OPENING = ['opening_stock'];
    private const ADDED = ['manual_addition', 'intake', 'processing_in'];
    private const RECEIVED = ['consignment_release', 'consignment_return_in', 'sale_return_in', 'sale_return_release'];
    private const SOLD = ['sale_out'];
    private const SENT_OUT = ['consignment_out', 'consignment_return_out', 'processing_out'];
    private const QUARANTINE_IN = ['consignment_in', 'sale_return_quarantine'];
    private const QUARANTINE_OUT = ['consignment_release', 'consignment_shortage', 'consignment_write_off', 'sale_return_release', 'sale_return_write_off'];

    public function __construct(private readonly Store $store)
    {
    }

    private static function q(mixed $value): string
    {
        return number_format((float) $value, 3, '.', '');
    }

    public function items(): array
    {
        $movements = [];
        $types = [];

        foreach (DB::table('stock_movements')
            ->where('store_id', $this->store->id)
            ->groupBy('stock_item_id', 'type')
            ->selectRaw('stock_item_id, type, SUM(quantity) AS qty')
            ->get() as $row) {
            $movements[$row->stock_item_id][$row->type] = self::q($row->qty);
            $types[$row->type] = true;
        }

        $levels = DB::table('stock_levels')
            ->where('store_id', $this->store->id)
            ->get()
            ->keyBy('stock_item_id');

        $itemIds = array_values(array_unique(array_merge(array_keys($movements), $levels->keys()->all())));

        $items = $itemIds === []
            ? collect()
            : DB::table('stock_items')->whereIn('id', $itemIds)->get(['id', 'description', 'category', 'unit'])->keyBy('id');

        $known = array_merge(
            self::OPENING, self::ADDED, self::RECEIVED, self::SOLD, self::SENT_OUT,
            self::QUARANTINE_IN, self::QUARANTINE_OUT
        );

        $sum = function (array $byType, array $names): string {
            $total = '0.000';
            foreach ($names as $name) {
                $total = bcadd($total, $byType[$name] ?? '0.000', 3);
            }

            return $total;
        };

        $rows = [];
        $unexplained = 0;
        $byUnit = [];

        foreach ($itemIds as $id) {
            $byType = $movements[$id] ?? [];
            $item = $items->get($id);
            $level = $levels->get($id);

            $opening = $sum($byType, self::OPENING);
            $added = $sum($byType, self::ADDED);
            $received = $sum($byType, self::RECEIVED);
            $sold = $sum($byType, self::SOLD);
            $sentOut = $sum($byType, self::SENT_OUT);

            $computedAvailable = bcsub(bcsub(bcadd(bcadd($opening, $added, 3), $received, 3), $sold, 3), $sentOut, 3);
            $levelAvailable = self::q($level->quantity ?? 0);

            $computedQuarantine = bcsub(
                $sum($byType, self::QUARANTINE_IN),
                bcsub($sum($byType, self::QUARANTINE_OUT), '0.000', 3),
                3
            );
            // consignment_return_in/out are not quarantine movements; only the listed types are.
            $levelQuarantine = self::q($level->quantity_quarantined ?? 0);

            $difference = bcsub($levelAvailable, $computedAvailable, 3);
            $quarantineDifference = bcsub($levelQuarantine, $computedQuarantine, 3);
            $balanced = bccomp($difference, '0', 3) === 0 && bccomp($quarantineDifference, '0', 3) === 0;

            if (! $balanced) {
                $unexplained++;
            }

            $unit = $item->unit ?? 'unspecified';
            $byUnit[$unit]['items'] = ($byUnit[$unit]['items'] ?? 0) + 1;
            $byUnit[$unit]['available'] = bcadd($byUnit[$unit]['available'] ?? '0.000', $levelAvailable, 3);
            $byUnit[$unit]['quarantined'] = bcadd($byUnit[$unit]['quarantined'] ?? '0.000', $levelQuarantine, 3);
            $byUnit[$unit]['sold'] = bcadd($byUnit[$unit]['sold'] ?? '0.000', $sold, 3);

            $rows[] = [
                'id' => (int) $id,
                'description' => $item->description ?? 'Item #'.$id,
                'category' => $item->category ?? 'Uncategorised',
                'unit' => $unit,
                'opening' => $opening,
                'added' => $added,
                'received' => $received,
                'sold' => $sold,
                'sent_out' => $sentOut,
                'computed_available' => $computedAvailable,
                'level_available' => $levelAvailable,
                'difference' => $difference,
                'computed_quarantine' => $computedQuarantine,
                'level_quarantine' => $levelQuarantine,
                'quarantine_difference' => $quarantineDifference,
                'balanced' => $balanced,
            ];
        }

        usort($rows, fn ($a, $b) => strcasecmp($a['description'], $b['description']));

        return [
            'items' => $rows,
            'unexplained_items' => $unexplained,
            'by_unit' => $byUnit,
            'unclassified_types' => array_values(array_diff(array_keys($types), $known)),
            'reversal_rows' => DB::table('stock_movements')
                ->where('store_id', $this->store->id)
                ->whereNotNull('reversal_of_id')
                ->count(),
        ];
    }
}
