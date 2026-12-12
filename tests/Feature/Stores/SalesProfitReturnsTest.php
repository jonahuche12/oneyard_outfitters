<?php

namespace Tests\Feature\Stores;

use App\Actions\Stock\RecordSaleReturn;
use App\Actions\Stock\RecordStockSale;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\SalesProfitData;
use App\Support\Stores\StoreBusinessDay;
use App\Support\Stores\StoreDashboardMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesProfitReturnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profit_panel_nets_returns_and_matches_the_dashboard(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now(), 'assigned_by' => $user->id]);
        $item = StockItem::query()->create([
            'store_id' => $store->id, 'description' => 'Profit return item', 'category' => 'fabric', 'unit' => StockItem::UNIT_YARD,
            'is_raw' => false, 'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING, 'created_by' => $user->id,
        ]);
        StockLevel::query()->create([
            'store_id' => $store->id, 'stock_item_id' => $item->id, 'quantity' => '50.000', 'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000', 'inventory_value' => '500.00', 'quarantine_value' => '0.00',
        ]);
        $store->dailyCashRecords()->create(['business_date' => StoreBusinessDay::today(), 'opening_cash' => '1000.00', 'opening_bank' => '0.00', 'opened_by' => $user->id]);

        app(RecordStockSale::class)->execute($user, $store, [
            'items' => [['stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100']],
            'initial_payment_full' => true, 'initial_payment_method' => 'cash',
        ]);

        $before = SalesProfitData::forStore($store, 28)['totals'];
        $this->assertSame('500.00', $before['revenue']);
        $this->assertSame('450.00', $before['profit']);

        app(RecordSaleReturn::class)->execute($user, $store, [
            'stock_item_id' => $item->id, 'quantity' => '2', 'unit_price' => '100',
            'customer_name' => 'Ada Obi', 'customer_phone' => '08030000000', 'reason' => 'Changed mind',
        ]);

        $after = SalesProfitData::forStore($store, 28);
        $t = $after['totals'];
        $this->assertSame('300.00', $t['revenue']);
        $this->assertSame('30.00', $t['cost']);
        $this->assertSame('270.00', $t['profit']);
        $this->assertSame('90.0', $t['margin_percent']);

        $today = (string) StoreBusinessDay::today();
        $dash = (new StoreDashboardMetrics($store, $today, $today))->performance();
        $this->assertSame($dash['revenue'], $t['revenue']);
        $this->assertSame($dash['cost_of_goods_sold'], $t['cost']);
        $this->assertSame($dash['gross_margin'], $t['profit']);

        $this->assertSame(270.0, (float) end($after['daily']['datasets'][0]['data']));
        $this->assertSame(270.0, (float) $after['items']['datasets'][0]['data'][0]);
    }
}
