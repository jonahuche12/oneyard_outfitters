<?php

namespace App\Actions\Stock;

use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSaleReturn;
use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreDebtEvent;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Rewards\SaleRewardHook;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Records stock coming back from a customer.
 *
 * Linked return: against a sale line. Quick return: no sale on record, so the
 * item, quantity, price it was sold at, and the customer's name and phone are given.
 * Money: the return first cancels any unpaid balance on the sale; the rest is owed
 * back to the customer. What is refunded now is recorded against today's open day;
 * what is not refunded becomes a debt the store owes.
 */
class RecordSaleReturn
{
    public function execute(User $actor, Store $store, array $data): StockSaleReturn
    {
        $v = Validator::make($data, [
            'stock_sale_item_id' => ['nullable', 'integer', 'min:1'],
            'stock_item_id' => ['nullable', 'integer', 'min:1', 'required_without:stock_sale_item_id'],
            'quantity' => ['required', 'regex:/^\d{1,9}(?:\.\d{1,3})?$/'],
            'unit_price' => ['nullable', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'required_without:stock_sale_item_id'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'condition' => ['nullable', 'in:restock,damaged'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'refund_amount' => ['nullable', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'refund_method' => ['nullable', 'in:cash,bank'],
        ])->validate();

        $quantity = (string) $v['quantity'];

        if (bccomp($quantity, '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantity returned must be greater than zero.']);
        }

        return DB::transaction(function () use ($actor, $store, $v, $quantity): StockSaleReturn {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            if (! $lockedActor->is_active) {
                throw new AuthorizationException('Inactive users cannot record returns.');
            }

            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);

            if (! $lockedStore->is_active) {
                throw new AuthorizationException('Returns cannot be recorded against an inactive store.');
            }

            $day = StoreBusinessDay::openRecordOrFail(
                $lockedStore,
                'Record opening balances before recording returns. Returns are unavailable after the business day is closed.'
            );

            $role = StoreStaff::query()
                ->where('user_id', $lockedActor->id)
                ->where('store_id', $lockedStore->id)
                ->whereIn('role', [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT])
                ->whereNull('ends_at')
                ->value('role');

            if (! $role) {
                throw new AuthorizationException('Only the assigned store coordinator or assistant can record returns.');
            }

            $sale = null;
            $saleItem = null;

            if (! empty($v['stock_sale_item_id'])) {
                $saleItem = StockSaleItem::query()->lockForUpdate()->find((int) $v['stock_sale_item_id']);
                $sale = $saleItem
                    ? StockSale::query()->where('store_id', $lockedStore->id)->lockForUpdate()->find($saleItem->stock_sale_id)
                    : null;

                if (! $saleItem || ! $sale) {
                    throw ValidationException::withMessages(['stock_sale_item_id' => 'Select a sale line that belongs to this store.']);
                }

                $itemId = (int) $saleItem->stock_item_id;
                $unitPrice = (string) $saleItem->unit_selling_price;

                $already = '0.000';
                foreach (StockSaleReturn::query()->where('stock_sale_item_id', $saleItem->id)->pluck('quantity') as $q) {
                    $already = bcadd($already, (string) $q, 3);
                }

                $left = bcsub((string) $saleItem->quantity, $already, 3);

                if (bccomp($quantity, $left, 3) > 0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Only '.rtrim(rtrim($left, '0'), '.').' of this line can still be returned.',
                    ]);
                }
            } else {
                $itemId = (int) $v['stock_item_id'];
                $unitPrice = bcadd((string) $v['unit_price'], '0', 2);

                if (bccomp($unitPrice, '0', 2) <= 0) {
                    throw ValidationException::withMessages(['unit_price' => 'The price it was sold at must be greater than zero.']);
                }
            }

            if (! StockItem::query()->whereKey($itemId)->exists()) {
                throw ValidationException::withMessages(['stock_item_id' => 'The selected stock item does not exist.']);
            }

            $level = StockLevel::query()
                ->where('store_id', $lockedStore->id)
                ->where('stock_item_id', $itemId)
                ->lockForUpdate()
                ->first();

            if (! $level) {
                throw ValidationException::withMessages(['stock_item_id' => 'This store does not hold that item, so it cannot take it back.']);
            }

            $returnValue = bcround(bcmul($quantity, $unitPrice, 8), 2);

            if (! $sale) {
                $limit = (string) config('stores.quick_return_assistant_limit', 20000);

                if ($role !== StoreStaff::ROLE_COORDINATOR && bccomp($returnValue, $limit, 2) > 0) {
                    throw new AuthorizationException('A return of this value without a sale on record must be recorded by the coordinator.');
                }
            }

            // Money split.
            $applied = '0.00';
            $refundable = $returnValue;

            if ($sale) {
                $paid = '0.00';
                foreach ($sale->payments()->pluck('amount') as $a) {
                    $paid = bcadd($paid, (string) $a, 2);
                }

                $appliedBefore = '0.00';
                $refundableBefore = '0.00';
                foreach (StockSaleReturn::query()->where('stock_sale_id', $sale->id)->get(['balance_applied', 'refundable_amount']) as $r) {
                    $appliedBefore = bcadd($appliedBefore, (string) $r->balance_applied, 2);
                    $refundableBefore = bcadd($refundableBefore, (string) $r->refundable_amount, 2);
                }

                $unpaid = bcsub(bcsub((string) $sale->total_amount, $paid, 2), $appliedBefore, 2);
                if (bccomp($unpaid, '0', 2) < 0) {
                    $unpaid = '0.00';
                }

                $applied = bccomp($returnValue, $unpaid, 2) < 0 ? $returnValue : $unpaid;
                $refundable = bcsub($returnValue, $applied, 2);

                $paidLeft = bcsub($paid, $refundableBefore, 2);
                if (bccomp($refundable, $paidLeft, 2) > 0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'This return would refund more than the customer paid on this sale.',
                    ]);
                }
            }

            $refunded = bcadd((string) ($v['refund_amount'] ?? '0'), '0', 2);
            $method = $v['refund_method'] ?? null;

            if (bccomp($refunded, '0', 2) > 0) {
                if (! $method) {
                    throw ValidationException::withMessages(['refund_method' => 'Choose cash or bank for the refund.']);
                }
                if (bccomp($refunded, $refundable, 2) > 0) {
                    throw ValidationException::withMessages(['refund_amount' => 'The refund cannot be more than the amount owed back to the customer.']);
                }
            } else {
                $method = null;
            }

            $owed = bcsub($refundable, $refunded, 2);

            $name = trim((string) ($v['customer_name'] ?? '')) ?: ($sale?->customer_name);
            $phone = trim((string) ($v['customer_phone'] ?? '')) ?: ($sale?->customer_phone);

            if (! $sale || bccomp($owed, '0', 2) > 0) {
                if (! $name) {
                    throw ValidationException::withMessages(['customer_name' => 'Enter the customer\'s name.']);
                }
                if (! $phone) {
                    throw ValidationException::withMessages(['customer_phone' => 'Enter the customer\'s phone number.']);
                }
            }

            // Stock: back into available stock at the sale's cost, or today's average for a quick return.
            $unitCost = $saleItem ? (string) $saleItem->unit_cost_snapshot : (string) $level->average_unit_cost;
            $lineCost = bcround(bcmul($quantity, $unitCost, 8), 2);

            $damaged = ($v['condition'] ?? 'restock') === 'damaged';

            if ($damaged) {
                // Damaged stock is not sellable: it goes to quarantine at cost, available stock is untouched.
                $level->quantity_quarantined = bcadd((string) $level->quantity_quarantined, $quantity, 3);
                $level->quarantine_value = bcadd((string) $level->quarantine_value, $lineCost, 2);
            } else {
                $newQty = bcadd((string) $level->quantity, $quantity, 3);
                $newValue = bcadd((string) $level->inventory_value, $lineCost, 2);
                $level->quantity = $newQty;
                $level->inventory_value = $newValue;
                $level->average_unit_cost = bccomp($newQty, '0', 3) === 0
                    ? '0.000000'
                    : bcround(bcdiv($newValue, $newQty, 12), 6);
            }
            $level->save();

            $debt = null;
            if (bccomp($owed, '0', 2) > 0) {
                $debt = StoreDebt::query()->create([
                    'store_id' => $lockedStore->id,
                    'created_by' => $lockedActor->id,
                    'status' => StoreDebt::STATUS_OPEN,
                    'creditor_name' => $name,
                    'creditor_phone' => $phone,
                    'amount' => $owed,
                    'description' => 'Refund owed to customer for returned stock'.($sale ? ' (sale '.$sale->sale_number.')' : '').'.',
                ]);

                StoreDebtEvent::query()->create([
                    'store_debt_id' => $debt->id,
                    'actor_id' => $lockedActor->id,
                    'event_type' => 'recorded',
                    'details' => ['amount' => $owed, 'source' => 'sale_return'],
                ]);
            }

            $return = StockSaleReturn::query()->create([
                'store_id' => $lockedStore->id,
                'stock_item_id' => $itemId,
                'stock_sale_id' => $sale?->id,
                'stock_sale_item_id' => $saleItem?->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'return_value' => $returnValue,
                'unit_cost' => $unitCost,
                'customer_name' => $name,
                'customer_phone' => $phone,
                'balance_applied' => $applied,
                'refundable_amount' => $refundable,
                'refunded_amount' => $refunded,
                'refund_method' => $method,
                'store_debt_id' => $debt?->id,
                'condition' => $damaged ? StockSaleReturn::CONDITION_DAMAGED : StockSaleReturn::CONDITION_RESTOCK,
                'reason' => trim($v['reason']),
                'store_daily_cash_record_id' => $day->id,
                'created_by' => $lockedActor->id,
            ]);

            StockMovement::query()->create([
                'stock_item_id' => $itemId,
                'store_id' => $lockedStore->id,
                'type' => $damaged ? StockMovement::TYPE_SALE_RETURN_QUARANTINE : StockMovement::TYPE_SALE_RETURN_IN,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'movement_value' => $lineCost,
                'source_type' => StockSaleReturn::class,
                'source_id' => $return->id,
                'reason' => ($damaged ? 'Damaged stock returned to quarantine' : 'Stock returned').($sale ? ' against '.$sale->sale_number : ' (no sale on record)'),
                'created_by' => $lockedActor->id,
            ]);

            if ($return->stock_sale_id) {
                SaleRewardHook::afterCommit((int) $return->stock_sale_id);
            }

            return $return;
        });
    }
}
