<?php

namespace Tests\Feature\Stores;

use App\Actions\Stock\RecordSaleReturn;
use App\Actions\Stock\RecordStockSale;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use App\Support\Stores\StoreSalesReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreSalesReportTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now(), 'assigned_by' => $user->id]);
        $item = StockItem::query()->create([
            'store_id' => $store->id, 'description' => 'Report item', 'category' => 'fabric', 'unit' => StockItem::UNIT_YARD,
            'is_raw' => false, 'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING, 'created_by' => $user->id,
        ]);
        StockLevel::query()->create([
            'store_id' => $store->id, 'stock_item_id' => $item->id, 'quantity' => '50.000', 'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000', 'inventory_value' => '500.00', 'quarantine_value' => '0.00',
        ]);
        $store->dailyCashRecords()->create(['business_date' => StoreBusinessDay::today(), 'opening_cash' => '1000.00', 'opening_bank' => '0.00', 'opened_by' => $user->id]);

        return [$store, $user, $item];
    }

    private function soldAndReturned(array $return = []): array
    {
        [$store, $user, $item] = $this->world();
        app(RecordStockSale::class)->execute($user, $store, [
            'items' => [['stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100']],
            'initial_payment_full' => true, 'initial_payment_method' => 'cash',
        ]);
        app(RecordSaleReturn::class)->execute($user, $store, array_merge([
            'stock_item_id' => $item->id, 'quantity' => '2', 'unit_price' => '100',
            'customer_name' => 'Ada Obi', 'customer_phone' => '08030000000', 'reason' => 'Changed mind',
        ], $return));

        return [$store, $user, $item];
    }

    public function test_net_revenue_and_the_returns_line(): void
    {
        [$store] = $this->soldAndReturned(['refund_amount' => '150', 'refund_method' => 'cash']);

        $r = StoreSalesReport::forStore($store, ['sales_date' => StoreBusinessDay::today()]);

        $this->assertSame('500.00', $r['sales_total']);
        $this->assertSame('200.00', $r['returns']['value']);
        $this->assertSame('300.00', $r['net_revenue']);
        $this->assertSame('150.00', $r['returns']['refunded_cash']);
        $this->assertSame('0.00', $r['returns']['refunded_bank']);
        $this->assertSame('50.00', $r['returns']['owed']);
        $this->assertSame('500.00', $r['collected']);
        $this->assertSame(['Cash' => '500.00'], $r['methods']);
        $this->assertSame('3', rtrim(rtrim($r['items'][0]['quantity'], '0'), '.'));
        $this->assertSame('300.00', $r['items'][0]['revenue']);
    }

    public function test_profit_is_absent_unless_asked_for_and_nets_returns(): void
    {
        [$store] = $this->soldAndReturned();
        $filters = ['sales_date' => StoreBusinessDay::today()];

        $this->assertArrayNotHasKey('profit', StoreSalesReport::forStore($store, $filters));

        $p = StoreSalesReport::forStore($store, $filters, true)['profit'];
        $this->assertSame('30.00', $p['cost']);          // 50 sold cost minus 20 restocked
        $this->assertSame('270.00', $p['gross_profit']); // 300 net revenue minus 30
        $this->assertSame('90.0', $p['margin_percent']);
    }

    public function test_a_day_with_no_activity_is_empty(): void
    {
        [$store] = $this->world();

        $r = StoreSalesReport::forStore($store, ['sales_date' => '2020-01-01']);

        $this->assertSame(0, $r['sales_count']);
        $this->assertSame('0.00', $r['net_revenue']);
        $this->assertSame([], $r['items']);
    }

    public function test_the_pdf_view_hides_profit_when_the_data_has_none(): void
    {
        [$store] = $this->soldAndReturned();
        $filters = ['sales_date' => StoreBusinessDay::today()];

        $without = view('stores.sales.pdf.sales', ['store' => $store, 'generatedAt' => 'now', 'report' => StoreSalesReport::forStore($store, $filters)])->render();
        $with = view('stores.sales.pdf.sales', ['store' => $store, 'generatedAt' => 'now', 'report' => StoreSalesReport::forStore($store, $filters, true)])->render();

        $this->assertStringNotContainsString('Gross profit', $without);
        $this->assertStringContainsString('Gross profit', $with);
        $this->assertStringContainsString('Net revenue', $without);
    }

    public function test_an_operator_downloads_a_pdf_and_an_outsider_cannot(): void
    {
        [$store, $user] = $this->soldAndReturned();
        [, $outsider] = $this->world();

        $this->actingAs($user)->post(route('stores.sales.report.pdf', $store), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($outsider)->post(route('stores.sales.report.pdf', $store), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertForbidden();
    }
}
