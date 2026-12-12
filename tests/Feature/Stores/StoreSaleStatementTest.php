<?php

namespace Tests\Feature\Stores;

use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use App\Models\StockSaleReturn;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreSaleStatement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreSaleStatementTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now(), 'assigned_by' => $user->id]);
        $item = StockItem::query()->create([
            'store_id' => $store->id, 'description' => 'Statement item', 'category' => 'fabric', 'unit' => StockItem::UNIT_YARD,
            'is_raw' => false, 'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING, 'created_by' => $user->id,
        ]);
        $sale = StockSale::query()->create([
            'store_id' => $store->id, 'sale_number' => 'SALE-'.Str::upper(Str::random(8)), 'customer_name' => 'Ada Obi',
            'customer_phone' => '08030000000', 'total_amount' => '500.00', 'sold_at' => now(), 'created_by' => $user->id,
        ]);
        StockSaleItem::query()->create([
            'stock_sale_id' => $sale->id, 'stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100.00',
            'line_total' => '500.00', 'unit_cost_snapshot' => '10.000000', 'line_cost_snapshot' => '50.00',
        ]);
        StockSalePayment::query()->create([
            'stock_sale_id' => $sale->id, 'amount' => '200.00', 'tip_amount' => '0.00', 'payment_method' => 'cash', 'paid_at' => now(), 'received_by' => $user->id,
        ]);
        StockSaleReturn::query()->create([
            'store_id' => $store->id, 'stock_item_id' => $item->id, 'stock_sale_id' => $sale->id, 'quantity' => '1', 'unit_price' => '100.00',
            'return_value' => '100.00', 'unit_cost' => '10.000000', 'balance_applied' => '100.00', 'refundable_amount' => '0.00',
            'refunded_amount' => '0.00', 'reason' => 'Wrong colour', 'created_by' => $user->id,
        ]);

        return [$store, $user, $sale];
    }

    public function test_the_statement_shows_items_payments_returns_and_balance(): void
    {
        [, , $sale] = $this->world();

        $s = StoreSaleStatement::forSale($sale);

        $this->assertSame('Ada Obi', $s['customer']);
        $this->assertCount(1, $s['items']);
        $this->assertCount(1, $s['payments']);
        $this->assertCount(1, $s['returns']);
        $this->assertSame(['total' => '500.00', 'paid' => '200.00', 'returns_applied' => '100.00', 'balance' => '200.00'], $s['totals']);
        $this->assertStringNotContainsString('cost', strtolower(json_encode($s)));
    }

    public function test_the_operator_downloads_one_sale_and_others_cannot(): void
    {
        [$store, $user, $sale] = $this->world();
        [, $outsider] = $this->world();
        [$otherStore, , $otherSale] = $this->world();

        $this->actingAs($user)->post(route('stores.sales.sale.pdf', [$store, $sale]), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($outsider)->post(route('stores.sales.sale.pdf', [$store, $sale]), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertForbidden();
        $this->actingAs($user)->post(route('stores.sales.sale.pdf', [$store, $otherSale]), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertNotFound();
    }

    public function test_the_report_pdfs_accept_a_chosen_range_and_need_both_dates(): void
    {
        [$store, $user] = $this->world();
        $range = ['store' => $store, 'sales_from' => '2026-12-01', 'sales_to' => '2026-12-12'];

        $this->actingAs($user)->post(route('stores.sales.report.pdf', $range), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->post(route('stores.sales.outstanding.pdf', $range), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->post(route('stores.sales.report.pdf', ['store' => $store, 'sales_from' => '2026-12-01']), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertSessionHasErrors('sales_to');
    }

    public function test_the_sales_page_has_both_range_dialogs(): void
    {
        $src = file_get_contents(resource_path('views/stores/sales/index.blade.php'));
        $this->assertStringContainsString("'dialogId' => 'pdf-range-sales'", $src);
        $this->assertStringContainsString("'dialogId' => 'pdf-range-outstanding'", $src);
    }
}
