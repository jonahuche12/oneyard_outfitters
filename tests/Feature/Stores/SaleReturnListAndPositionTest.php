<?php

namespace Tests\Feature\Stores;

use App\Actions\Stock\RecordSaleReturn;
use App\Actions\Stock\RecordStockSale;
use App\Models\Customer;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageCompanyPosition;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SaleReturnListAndPositionTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now(), 'assigned_by' => $user->id,
        ]);
        $item = StockItem::query()->create([
            'store_id' => $store->id, 'description' => 'List item', 'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD, 'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING, 'created_by' => $user->id,
        ]);
        StockLevel::query()->create([
            'store_id' => $store->id, 'stock_item_id' => $item->id, 'quantity' => '50.000',
            'quantity_quarantined' => '0.000', 'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00', 'quarantine_value' => '0.00',
        ]);
        $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(), 'opening_cash' => '1000.00',
            'opening_bank' => '0.00', 'opened_by' => $user->id,
        ]);
        $customer = Customer::query()->create([
            'store_id' => $store->id, 'customer_code' => 'CUS-'.strtoupper(Str::random(8)),
            'name' => 'Part Payer', 'phone' => '08012345678', 'is_active' => true,
        ]);
        // 5 x 100 = 500, paid 200, unpaid 300.
        $sale = app(RecordStockSale::class)->execute($user, $store, [
            'customer_id' => $customer->id,
            'items' => [['stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100']],
            'initial_payment_amount' => '200',
            'initial_payment_method' => 'cash',
        ]);

        return [$store, $user, $sale];
    }

    private function giveBack(User $user, Store $store, $sale, string $qty): void
    {
        app(RecordSaleReturn::class)->execute($user, $store, [
            'stock_sale_item_id' => $sale->items()->firstOrFail()->id,
            'quantity' => $qty, 'reason' => 'Customer returned goods',
            'customer_name' => 'Part Payer', 'customer_phone' => '08012345678',
        ]);
    }

    public function test_a_part_paid_sale_is_on_the_outstanding_list(): void
    {
        [$store, $user, $sale] = $this->world();

        $this->actingAs($user)->get(route('stores.sales.outstanding', $store))
            ->assertOk()->assertSee($sale->sale_number);
    }

    public function test_a_partly_returned_sale_stays_listed_until_the_balance_is_gone(): void
    {
        [$store, $user, $sale] = $this->world();
        $this->giveBack($user, $store, $sale, '2'); // cancels 200 of the 300 unpaid

        $this->actingAs($user)->get(route('stores.sales.outstanding', $store))
            ->assertOk()->assertSee($sale->sale_number);
    }

    public function test_a_fully_returned_sale_leaves_the_outstanding_list(): void
    {
        [$store, $user, $sale] = $this->world();
        $this->giveBack($user, $store, $sale, '5'); // return value 500 covers the 300 unpaid

        $this->actingAs($user)->get(route('stores.sales.outstanding', $store))
            ->assertOk()->assertDontSee($sale->sale_number);
    }

    public function test_arbitrage_sale_receivables_are_net_of_returns(): void
    {
        [$store, $user, $sale] = $this->world();
        $this->assertSame('300.00', (new ArbitrageCompanyPosition())->calculate()['sale_receivables']);

        $this->giveBack($user, $store, $sale, '2');
        $this->assertSame('100.00', (new ArbitrageCompanyPosition())->calculate()['sale_receivables']);

        $this->giveBack($user, $store, $sale, '3');
        $this->assertSame('0.00', (new ArbitrageCompanyPosition())->calculate()['sale_receivables']);
    }
}
