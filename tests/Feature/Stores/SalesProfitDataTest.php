<?php

namespace Tests\Feature\Stores;

use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\Store;
use App\Models\User;
use App\Support\Stores\SalesProfitData;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesProfitDataTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-06 12:00:00');
        config(['stores.timezone' => 'Africa/Lagos']);

        $this->store = Store::query()->create(['name' => 'Profit Data', 'code' => 'PRD01', 'is_active' => true]);
        $this->user = User::factory()->create(['is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function item(string $name = 'Cloth', ?Store $store = null): StockItem
    {
        return StockItem::query()->create([
            'store_id' => ($store ?? $this->store)->id,
            'description' => $name,
            'category' => 'Test',
            'grade' => 'A',
            'unit' => 'yard',
            'is_raw' => false,
            'unit_cost' => '1000.000000',
            'suggested_price' => '1500.00',
            'current_market_price' => '1500.00',
            'approval_status' => 'approved',
            'created_by' => $this->user->id,
        ]);
    }

    private function sale(string $soldAtUtc, array $lines, ?Store $store = null): StockSale
    {
        $store ??= $this->store;
        $total = '0.00';
        foreach ($lines as $l) {
            $total = bcadd($total, $l['total'], 2);
        }

        $sale = StockSale::query()->create([
            'store_id' => $store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => $total,
            'sold_at' => $soldAtUtc,
            'created_by' => $this->user->id,
        ]);

        foreach ($lines as $l) {
            StockSaleItem::query()->create([
                'stock_sale_id' => $sale->id,
                'stock_item_id' => $l['item']->id,
                'quantity' => $l['qty'] ?? '1.000',
                'unit_selling_price' => $l['total'],
                'line_total' => $l['total'],
                'unit_cost_snapshot' => $l['cost'],
                'line_cost_snapshot' => $l['cost'],
            ]);
        }

        return $sale;
    }

    public function test_profit_and_margin_come_from_the_recorded_cost(): void
    {
        $item = $this->item();
        $this->sale('2026-12-05 10:00:00', [['item' => $item, 'total' => '1000.00', 'cost' => '600.00']]);
        $this->sale('2026-12-06 09:00:00', [['item' => $item, 'total' => '500.00', 'cost' => '200.00']]);

        $t = SalesProfitData::forStore($this->store, 28)['totals'];

        $this->assertSame('1500.00', $t['revenue']);
        $this->assertSame('800.00', $t['cost']);
        $this->assertSame('700.00', $t['profit']);
        $this->assertSame('46.7', $t['margin_percent']);
        $this->assertSame(0, $t['uncosted_lines']);
    }

    public function test_uncosted_lines_are_counted_and_left_out_of_profit(): void
    {
        // One line per item per sale, so the uncosted line uses a second item.
        $costed = $this->item('Costed');
        $uncosted = $this->item('Uncosted');
        $this->sale('2026-12-05 10:00:00', [
            ['item' => $costed, 'total' => '1000.00', 'cost' => '600.00'],
            ['item' => $uncosted, 'total' => '400.00', 'cost' => null],
        ]);

        $t = SalesProfitData::forStore($this->store, 28)['totals'];

        $this->assertSame('1400.00', $t['revenue']);
        $this->assertSame('600.00', $t['cost']);
        $this->assertSame('400.00', $t['profit']);
        $this->assertSame(1, $t['uncosted_lines']);
        $this->assertSame('400.00', $t['uncosted_revenue']);
    }

    public function test_other_stores_sales_are_ignored(): void
    {
        $other = Store::query()->create(['name' => 'Other Profit', 'code' => 'PRD02', 'is_active' => true]);

        $this->sale('2026-12-05 10:00:00', [['item' => $this->item(), 'total' => '1000.00', 'cost' => '600.00']]);
        $this->sale('2026-12-05 10:00:00', [['item' => $this->item('Other', $other), 'total' => '9000.00', 'cost' => '1.00']], $other);

        $t = SalesProfitData::forStore($this->store, 28)['totals'];

        $this->assertSame('1000.00', $t['revenue']);
        $this->assertSame('400.00', $t['profit']);
    }

    public function test_the_lagos_day_decides_which_day_a_sale_counts_on(): void
    {
        // 23:30 UTC on 5 Dec is 00:30 on 6 Dec in Lagos.
        $this->sale('2026-12-05 23:30:00', [['item' => $this->item(), 'total' => '1000.00', 'cost' => '400.00']]);

        $daily = SalesProfitData::forStore($this->store, 7)['daily'];

        $this->assertNotNull($daily);
        $labels = $daily['labels'];
        $data = $daily['datasets'][0]['data'];

        $this->assertSame(600.0, $data[array_search('06 Dec', $labels, true)]);
        $this->assertSame(0.0, $data[array_search('05 Dec', $labels, true)]);
    }

    public function test_the_range_limits_which_sales_count(): void
    {
        $item = $this->item();
        $this->sale('2026-12-05 10:00:00', [['item' => $item, 'total' => '1000.00', 'cost' => '600.00']]);
        $this->sale('2026-11-01 10:00:00', [['item' => $item, 'total' => '5000.00', 'cost' => '1000.00']]);

        $this->assertSame('1000.00', SalesProfitData::forStore($this->store, 7)['totals']['revenue']);
        $this->assertSame('1000.00', SalesProfitData::forStore($this->store, 28)['totals']['revenue']);
        $this->assertSame('6000.00', SalesProfitData::forStore($this->store, 90)['totals']['revenue']);
        $this->assertSame(28, SalesProfitData::forStore($this->store, 13)['days']);
    }

    public function test_items_are_ranked_by_profit(): void
    {
        $a = $this->item('Aso Oke');
        $b = $this->item('Lace');

        $this->sale('2026-12-05 10:00:00', [
            ['item' => $a, 'total' => '1000.00', 'cost' => '900.00'],
            ['item' => $b, 'total' => '1000.00', 'cost' => '100.00'],
        ]);

        $items = SalesProfitData::forStore($this->store, 28)['items'];

        // The chart labels with the item's stock code, as SalesChartData does.
        $this->assertSame([$b->name, $a->name], $items['labels']);
        $this->assertSame([900.0, 100.0], $items['datasets'][0]['data']);
    }

    public function test_an_empty_period_has_no_charts_and_no_margin(): void
    {
        $r = SalesProfitData::forStore($this->store, 28);

        $this->assertNull($r['daily']);
        $this->assertNull($r['items']);
        $this->assertNull($r['totals']['margin_percent']);
        $this->assertSame('0.00', $r['totals']['profit']);
    }
}
