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
use App\Support\Stores\StoreCashMetrics;
use App\Support\Stores\StoreDashboardMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SaleReturnMoneyFiguresTest extends TestCase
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
            'store_id' => $store->id, 'description' => 'Money item', 'category' => 'fabric',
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

        return [$store, $user, $item];
    }

    // 5 x 100 = 500 paid in cash.
    private function paidSale(User $user, Store $store, StockItem $item)
    {
        return app(RecordStockSale::class)->execute($user, $store, [
            'items' => [['stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100']],
            'initial_payment_full' => true,
            'initial_payment_method' => 'cash',
        ]);
    }

    private function giveBack(User $user, Store $store, $sale, array $extra = [])
    {
        return app(RecordSaleReturn::class)->execute($user, $store, array_merge([
            'stock_sale_item_id' => $sale->items()->firstOrFail()->id,
            'quantity' => '2', 'reason' => 'Customer returned goods',
            'customer_name' => 'Ada Obi', 'customer_phone' => '08030000000',
        ], $extra));
    }

    private function row(Store $store): array
    {
        $today = StoreBusinessDay::today();

        return (new StoreCashMetrics($store, $today, $today))->reconciliation()[0];
    }

    private function performance(Store $store): array
    {
        $today = StoreBusinessDay::today();

        return (new StoreDashboardMetrics($store, $today, $today))->performance();
    }

    public function test_a_store_without_returns_is_unchanged(): void
    {
        [$store, $user, $item] = $this->world();
        $this->paidSale($user, $store, $item);

        $row = $this->row($store);
        $this->assertSame('0.00', $row['sale_refunds_cash']);
        $this->assertSame('1500.00', $row['expected_cash']);

        $perf = $this->performance($store);
        $this->assertSame('500.00', $perf['revenue']);
        $this->assertSame('0.00', $perf['returns_value']);
        $this->assertSame('450.00', $perf['gross_margin']);
    }

    public function test_a_cash_refund_lowers_expected_cash(): void
    {
        [$store, $user, $item] = $this->world();
        $sale = $this->paidSale($user, $store, $item);

        $this->giveBack($user, $store, $sale, ['refund_amount' => '200', 'refund_method' => 'cash']);

        $row = $this->row($store);
        $this->assertSame('200.00', $row['sale_refunds_cash']);
        $this->assertSame('1300.00', $row['expected_cash']);
    }

    public function test_money_owed_instead_of_refunded_leaves_expected_cash_alone(): void
    {
        [$store, $user, $item] = $this->world();
        $sale = $this->paidSale($user, $store, $item);

        $this->giveBack($user, $store, $sale);

        $row = $this->row($store);
        $this->assertSame('0.00', $row['sale_refunds_cash']);
        $this->assertSame('1500.00', $row['expected_cash']);
    }

    public function test_revenue_cost_and_margin_are_net_of_a_return(): void
    {
        [$store, $user, $item] = $this->world();
        $sale = $this->paidSale($user, $store, $item);

        $this->giveBack($user, $store, $sale);

        $perf = $this->performance($store);
        $this->assertSame('300.00', $perf['revenue']);
        $this->assertSame('200.00', $perf['returns_value']);
        $this->assertSame('20.00', $perf['returns_cost']);
        $this->assertSame('30.00', $perf['cost_of_goods_sold']);
        $this->assertSame('270.00', $perf['gross_margin']);
    }
}
