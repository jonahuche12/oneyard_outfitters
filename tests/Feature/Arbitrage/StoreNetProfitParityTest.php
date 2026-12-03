<?php

namespace Tests\Feature\Arbitrage;

use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\User;
use App\Support\Arbitrage\StoreNetProfit;
use App\Support\Stores\StorePoolCalculator;
use App\Support\Stores\StorePoolCycleBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Guards against the arbitrage net-profit formula drifting from the store pool's.
 * Both are fed the same sales and must agree on every figure they share.
 */
class StoreNetProfitParityTest extends TestCase
{
    use RefreshDatabase;

    private const SIX = [
        '2026-12-01', '2026-12-02', '2026-12-03',
        '2026-12-04', '2026-12-05', '2026-12-06',
    ];

    private Store $store;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 12:00:00');
        config([
            'stores.pool_cutover_date' => null,
            'stores.pool_cycle_days' => 6,
            'stores.timezone' => 'Africa/Lagos',
        ]);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->store = Store::query()->create(['name' => 'Parity Store', 'code' => 'PAR01', 'is_active' => true]);

        foreach (self::SIX as $date) {
            DB::table('store_daily_cash_records')->insert([
                'store_id' => $this->store->id,
                'business_date' => $date,
                'opening_cash' => '0.00',
                'opening_bank' => '0.00',
                'closing_cash' => '0.00',
                'closing_bank' => '0.00',
                'opened_by' => $this->user->id,
                'closed_by' => $this->user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sale(string $soldAtUtc, string $total, string $cost, ?string $paid = null): void
    {
        $item = StockItem::query()->create([
            'store_id' => $this->store->id,
            'description' => 'Item '.str()->random(5),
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

        $sale = StockSale::query()->create([
            'store_id' => $this->store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => $total,
            'sold_at' => $soldAtUtc,
            'created_by' => $this->user->id,
        ]);

        StockSaleItem::query()->create([
            'stock_sale_id' => $sale->id,
            'stock_item_id' => $item->id,
            'quantity' => '10.000',
            'unit_selling_price' => bcdiv($total, '10', 2),
            'line_total' => $total,
            'unit_cost_snapshot' => bcdiv($cost, '10', 6),
            'line_cost_snapshot' => $cost,
        ]);

        if ($paid !== null) {
            StockSalePayment::query()->create([
                'stock_sale_id' => $sale->id,
                'amount' => $paid,
                'tip_amount' => '0.00',
                'payment_method' => 'cash',
                'paid_at' => $soldAtUtc,
                'received_by' => $this->user->id,
            ]);
        }
    }

    private function bothResults(): array
    {
        $cycle = (new StorePoolCycleBuilder($this->store))->next();
        $pool = (new StorePoolCalculator($this->store, $cycle))->calculate();
        $arbitrage = StoreNetProfit::forRange($this->store, $cycle['from'], $cycle['to']);

        return [$pool, $arbitrage];
    }

    private function assertParity(array $pool, array $arbitrage): void
    {
        $this->assertSame($pool['revenue'], $arbitrage['revenue']);
        $this->assertSame($pool['collections'], $arbitrage['collections']);
        $this->assertSame($pool['collection_ratio'], $arbitrage['collection_ratio']);
        $this->assertSame($pool['gross_margin'], $arbitrage['gross_margin']);
        $this->assertSame($pool['collected_margin'], $arbitrage['collected_margin']);
        $this->assertSame($pool['operating_expenses'], $arbitrage['operating_expenses']);
        $this->assertSame($pool['net_profit'], $arbitrage['net_profit']);
    }

    public function test_a_part_paid_sale_gives_the_same_net_profit_in_both(): void
    {
        $this->sale('2026-12-02 10:00:00', '1000.00', '600.00', '400.00');

        [$pool, $arbitrage] = $this->bothResults();

        $this->assertSame('160.00', $arbitrage['collected_margin']);
        $this->assertParity($pool, $arbitrage);
    }

    public function test_several_sales_and_full_collection_give_the_same_net_profit_in_both(): void
    {
        $this->sale('2026-12-01 09:00:00', '2500.00', '1500.00', '2500.00');
        $this->sale('2026-12-04 15:00:00', '1200.50', '900.25', '600.00');
        $this->sale('2026-12-05 08:00:00', '300.00', '350.00', null);

        [$pool, $arbitrage] = $this->bothResults();

        $this->assertParity($pool, $arbitrage);
    }

    public function test_a_period_with_no_sales_agrees_too(): void
    {
        [$pool, $arbitrage] = $this->bothResults();

        $this->assertSame('0.00', $arbitrage['net_profit']);
        $this->assertParity($pool, $arbitrage);
    }
}
