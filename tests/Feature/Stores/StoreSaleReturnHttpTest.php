<?php

namespace Tests\Feature\Stores;

use App\Actions\Stock\RecordSaleReturn;
use App\Actions\Stock\RecordStockSale;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockSaleReturn;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreSaleReturnHttpTest extends TestCase
{
    use RefreshDatabase;

    private function join(Store $store, string $role): User
    {
        $u = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $u->id, 'role' => $role,
            'starts_at' => now(), 'assigned_by' => $u->id,
        ]);

        return $u;
    }

    private function world(): array
    {
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);
        $coord = $this->join($store, StoreStaff::ROLE_COORDINATOR);
        $item = StockItem::query()->create([
            'store_id' => $store->id, 'description' => 'Http item', 'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD, 'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING, 'created_by' => $coord->id,
        ]);
        StockLevel::query()->create([
            'store_id' => $store->id, 'stock_item_id' => $item->id, 'quantity' => '50.000',
            'quantity_quarantined' => '0.000', 'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00', 'quarantine_value' => '0.00',
        ]);
        $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(), 'opening_cash' => '1000.00',
            'opening_bank' => '0.00', 'opened_by' => $coord->id,
        ]);
        $sale = app(RecordStockSale::class)->execute($coord, $store, [
            'items' => [['stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100']],
            'initial_payment_full' => true, 'initial_payment_method' => 'cash',
        ]);

        return [$store, $coord, $item, $sale];
    }

    public function test_a_coordinator_records_a_linked_return(): void
    {
        [$store, $coord, , $sale] = $this->world();

        $this->actingAs($coord)->post(route('stores.sales.returns.store', $store), [
            'stock_sale_item_id' => $sale->items()->firstOrFail()->id, 'quantity' => '2',
            'reason' => 'Customer returned goods', 'refund_amount' => '200', 'refund_method' => 'cash',
            '_sale' => $sale->id,
        ])->assertRedirect(route('stores.sales.index', $store).'#sale-'.$sale->id)
            ->assertSessionHas('success');

        $this->assertSame(1, StockSaleReturn::query()->count());
    }

    public function test_an_outsider_is_forbidden(): void
    {
        [$store, , $item] = $this->world();
        $outsider = User::factory()->create(['is_active' => true]);

        $this->actingAs($outsider)->post(route('stores.sales.returns.store', $store), [
            'stock_item_id' => $item->id, 'quantity' => '1', 'unit_price' => '100',
            'customer_name' => 'A B', 'customer_phone' => '08030000000', 'reason' => 'Changed mind',
        ])->assertForbidden();

        $this->assertSame(0, StockSaleReturn::query()->count());
    }

    public function test_an_assistant_is_refused_a_large_quick_return(): void
    {
        [$store, , $item] = $this->world();
        $assistant = $this->join($store, StoreStaff::ROLE_ASSISTANT);

        $this->actingAs($assistant)->post(route('stores.sales.returns.store', $store), [
            'stock_item_id' => $item->id, 'quantity' => '1', 'unit_price' => '30000',
            'customer_name' => 'A B', 'customer_phone' => '08030000000', 'reason' => 'Changed mind',
        ])->assertForbidden();

        $this->assertSame(0, StockSaleReturn::query()->count());
    }

    public function test_money_owed_needs_the_customer_name_and_nothing_is_written(): void
    {
        [$store, $coord, , $sale] = $this->world();

        $this->actingAs($coord)->post(route('stores.sales.returns.store', $store), [
            'stock_sale_item_id' => $sale->items()->firstOrFail()->id, 'quantity' => '2',
            'reason' => 'Customer returned goods',
        ])->assertSessionHasErrors('customer_name');

        $this->assertSame(0, StockSaleReturn::query()->count());
    }

    public function test_only_the_coordinator_can_dispose_of_returned_stock(): void
    {
        [$store, $coord, $item] = $this->world();
        $assistant = $this->join($store, StoreStaff::ROLE_ASSISTANT);

        app(RecordSaleReturn::class)->execute($coord, $store, [
            'stock_item_id' => $item->id, 'quantity' => '2', 'unit_price' => '100',
            'customer_name' => 'Ada Obi', 'customer_phone' => '08030000000',
            'reason' => 'Customer changed mind', 'condition' => 'damaged',
        ]);

        $payload = ['stock_item_id' => $item->id, 'quantity' => '1', 'mode' => 'release', 'reason' => 'Checked, still sellable'];

        $this->actingAs($assistant)->post(route('stores.sales.returns.dispose', $store), $payload)->assertForbidden();
        $this->assertSame(0, DB::table('stock_movements')->where('type', 'sale_return_release')->count());

        $this->actingAs($coord)->post(route('stores.sales.returns.dispose', $store), $payload)
            ->assertRedirect(route('stores.sales.index', $store))->assertSessionHas('success');
        $this->assertSame(1, DB::table('stock_movements')->where('type', 'sale_return_release')->count());
    }
}
