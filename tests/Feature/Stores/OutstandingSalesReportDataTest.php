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
use App\Support\Stores\StoreBusinessDay;
use App\Support\Stores\StoreOutstandingSalesReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutstandingSalesReportDataTest extends TestCase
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
            'store_id' => $store->id, 'description' => 'Report item', 'category' => 'fabric',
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
        $sale = app(RecordStockSale::class)->execute($user, $store, [
            'customer_id' => $customer->id,
            'items' => [['stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100']],
            'initial_payment_amount' => '200', 'initial_payment_method' => 'cash',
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

    public function test_a_part_paid_sale_has_correct_row_and_totals(): void
    {
        [$store] = $this->world();
        $r = StoreOutstandingSalesReport::forStore($store);

        $this->assertSame(1, $r['count']);
        $row = $r['rows'][0];
        $this->assertSame('Part Payer', $row['customer']);
        $this->assertSame('500.00', $row['total']);
        $this->assertSame('200.00', $row['paid']);
        $this->assertSame('0.00', $row['returns']);
        $this->assertSame('300.00', $row['balance']);
        $this->assertSame(0, $row['age_days']);
        $this->assertSame('300.00', $r['totals']['balance']);
    }

    public function test_a_return_lowers_the_balance_and_a_full_return_removes_the_sale(): void
    {
        [$store, $user, $sale] = $this->world();

        $this->giveBack($user, $store, $sale, '2');
        $r = StoreOutstandingSalesReport::forStore($store);
        $this->assertSame('200.00', $r['rows'][0]['returns']);
        $this->assertSame('100.00', $r['rows'][0]['balance']);

        $this->giveBack($user, $store, $sale, '1');
        $this->assertSame(0, StoreOutstandingSalesReport::forStore($store)['count']);
    }

    public function test_the_date_filter_narrows_the_rows(): void
    {
        [$store] = $this->world();

        $this->assertSame(0, StoreOutstandingSalesReport::forStore($store, ['sales_date' => '2000-01-01'])['count']);
        $this->assertSame(1, StoreOutstandingSalesReport::forStore($store, [
            'sales_from' => now()->subDay()->format('Y-m-d'), 'sales_to' => now()->addDay()->format('Y-m-d'),
        ])['count']);
    }

    public function test_the_outstanding_pdf_dialog_shows_on_the_outstanding_tab_only(): void
    {
        [$store, $user] = $this->world();

        $this->actingAs($user)->get(route('stores.sales.outstanding', ['store' => $store, 'sales_date' => '2026-01-05']))
            ->assertOk()->assertSee('pdf-range-outstanding', false)->assertSee('pdf-range-sales', false)
            ->assertSee('sales_date=2026-01-05', false);

        $this->actingAs($user)->get(route('stores.sales.index', $store))
            ->assertOk()->assertDontSee('pdf-range-outstanding', false)->assertSee('pdf-range-sales', false);
    }
}
