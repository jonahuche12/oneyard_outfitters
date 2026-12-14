<?php

namespace Tests\Feature\Rewards\Concerns;

use App\Actions\Stock\RecordSaleReturn;
use App\Actions\Stock\RecordStockSale;
use App\Models\Customer;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Str;

trait BuildsRewardWorld
{
    /**
     * @return array{0: Store, 1: User, 2: StockItem}
     */
    protected function rewardStore(): array
    {
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $coordinator = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $coordinator->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now(),
            'assigned_by' => $coordinator->id,
        ]);

        $item = StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Reward item',
            'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD,
            'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING,
            'created_by' => $coordinator->id,
        ]);

        StockLevel::query()->create([
            'store_id' => $store->id,
            'stock_item_id' => $item->id,
            'quantity' => '1000.000',
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => '10000.00',
            'quarantine_value' => '0.00',
        ]);

        $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(),
            'opening_cash' => '1000.00',
            'opening_bank' => '0.00',
            'opened_by' => $coordinator->id,
        ]);

        return [$store, $coordinator, $item];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function rewardCustomer(Store $store, array $overrides = []): Customer
    {
        return Customer::query()->create(array_merge([
            'store_id' => $store->id,
            'customer_code' => strtoupper(Str::random(8)),
            'name' => 'Reward Customer',
            'phone' => '08031234567',
            'is_active' => true,
        ], $overrides));
    }

    protected function rewardSale(
        User $coordinator,
        Store $store,
        StockItem $item,
        ?Customer $customer,
        string $price,
        string $quantity = '1',
        ?string $paid = null,
    ): StockSale {
        $data = [
            'items' => [[
                'stock_item_id' => $item->id,
                'quantity' => $quantity,
                'unit_selling_price' => $price,
            ]],
            'initial_payment_method' => 'cash',
        ];

        if ($customer) {
            $data['customer_id'] = $customer->id;
        }

        if ($paid === null) {
            $data['initial_payment_full'] = true;
        } else {
            $data['initial_payment_amount'] = $paid;
        }

        return app(RecordStockSale::class)->execute($coordinator, $store, $data);
    }

    protected function rewardReturn(User $coordinator, Store $store, StockSale $sale, string $quantity)
    {
        return app(RecordSaleReturn::class)->execute($coordinator, $store, [
            'stock_sale_item_id' => $sale->items()->first()->id,
            'quantity' => $quantity,
            'reason' => 'Customer returned the item',
            'condition' => 'restock',
        ]);
    }
}
