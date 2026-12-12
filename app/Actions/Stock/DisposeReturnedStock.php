<?php

namespace App\Actions\Stock;

use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Moves stock that came back damaged (sale_return_quarantine) out of quarantine:
 * release it back to available stock at cost, or write it off as a stock loss.
 * Coordinator only. The most that can be disposed of is what came in through
 * sale-return quarantine and has not been disposed of yet, so consignment quarantine is untouched.
 */
class DisposeReturnedStock
{
    public const MODE_RELEASE = 'release';
    public const MODE_WRITE_OFF = 'write_off';

    public function execute(User $actor, Store $store, int $itemId, string $quantity, string $mode, string $reason): StockMovement
    {
        $v = Validator::make(
            ['quantity' => $quantity, 'mode' => $mode, 'reason' => $reason],
            [
                'quantity' => ['required', 'regex:/^\d{1,9}(?:\.\d{1,3})?$/'],
                'mode' => ['required', 'in:release,write_off'],
                'reason' => ['required', 'string', 'min:10', 'max:500'],
            ]
        )->validate();

        if (bccomp($v['quantity'], '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
        }

        return DB::transaction(function () use ($actor, $store, $itemId, $v): StockMovement {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            if (! $lockedActor->is_active) {
                throw new AuthorizationException('Inactive users cannot dispose of returned stock.');
            }

            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);
            $isCoordinator = StoreStaff::query()
                ->where('store_id', $lockedStore->id)
                ->where('user_id', $lockedActor->id)
                ->where('role', StoreStaff::ROLE_COORDINATOR)
                ->whereNull('ends_at')
                ->exists();
            if (! $lockedStore->is_active || ! $isCoordinator) {
                throw new AuthorizationException('Only the store coordinator can dispose of returned stock.');
            }

            $level = StockLevel::query()
                ->where('store_id', $lockedStore->id)
                ->where('stock_item_id', $itemId)
                ->lockForUpdate()
                ->first();
            if (! $level) {
                throw ValidationException::withMessages(['stock_item_id' => 'This item is not held by the store.']);
            }

            $sum = fn (string $type) => (string) (DB::table('stock_movements')
                ->where('store_id', $lockedStore->id)->where('stock_item_id', $itemId)
                ->where('type', $type)->sum('quantity') ?? 0);
            $disposable = bcsub(
                bcsub(
                    number_format((float) $sum(StockMovement::TYPE_SALE_RETURN_QUARANTINE), 3, '.', ''),
                    number_format((float) $sum(StockMovement::TYPE_SALE_RETURN_RELEASE), 3, '.', ''),
                    3
                ),
                number_format((float) $sum(StockMovement::TYPE_SALE_RETURN_WRITE_OFF), 3, '.', ''),
                3
            );
            $inQuarantine = (string) $level->quantity_quarantined;
            if (bccomp($disposable, $inQuarantine, 3) > 0) {
                $disposable = $inQuarantine;
            }

            $quantity = $v['quantity'];
            if (bccomp($quantity, $disposable, 3) > 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Only '.$disposable.' of returned stock is waiting in quarantine for this item.',
                ]);
            }

            $wholePool = bccomp($quantity, $inQuarantine, 3) === 0;
            $unitCost = bcdiv((string) $level->quarantine_value, $inQuarantine, 8);
            $value = $wholePool ? (string) $level->quarantine_value : bcround(bcmul($quantity, $unitCost, 8), 2);

            $level->quantity_quarantined = bcsub($inQuarantine, $quantity, 3);
            $level->quarantine_value = bcsub((string) $level->quarantine_value, $value, 2);

            $release = $v['mode'] === self::MODE_RELEASE;
            if ($release) {
                $newQty = bcadd((string) $level->quantity, $quantity, 3);
                $newValue = bcadd((string) $level->inventory_value, $value, 2);
                $level->quantity = $newQty;
                $level->inventory_value = $newValue;
                $level->average_unit_cost = bcround(bcdiv($newValue, $newQty, 12), 6);
            }
            $level->save();

            return StockMovement::query()->create([
                'stock_item_id' => $itemId,
                'store_id' => $lockedStore->id,
                'type' => $release ? StockMovement::TYPE_SALE_RETURN_RELEASE : StockMovement::TYPE_SALE_RETURN_WRITE_OFF,
                'quantity' => $quantity,
                'unit_cost' => bcround($unitCost, 6),
                'movement_value' => $value,
                'source_type' => StockLevel::class,
                'source_id' => $level->id,
                'reason' => ($release ? 'Returned stock released to sale: ' : 'Returned stock written off: ').$v['reason'],
                'created_by' => $lockedActor->id,
            ]);
        });
    }
}
