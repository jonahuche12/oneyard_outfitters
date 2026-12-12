<?php

namespace Tests\Feature\Arbitrage;

use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\StoreExpense;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageCyclePlan;
use App\Support\Arbitrage\ArbitrageProfitAggregator;
use App\Support\Arbitrage\StoreNetProfit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The cycle preview shows which expenses counted and how much they reduced the pool.
 */
class ArbitrageExpenseBreakdownTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private User $user;

    private int $recordId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'stores.timezone' => 'Africa/Lagos',
            'arbitrage.pool_rate' => 0.05,
            'arbitrage.rules.effective_date' => null,
        ]);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->store = Store::query()->create(['name' => 'Breakdown Store', 'code' => 'BRK01', 'is_active' => true]);

        $this->recordId = DB::table('store_daily_cash_records')->insertGetId([
            'store_id' => $this->store->id,
            'business_date' => '2026-12-10',
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => '0.00',
            'closing_bank' => '0.00',
            'opened_by' => $this->user->id,
            'closed_by' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Revenue 10,000, cost 4,000, fully collected: collected margin 6,000.
        $item = StockItem::query()->create([
            'store_id' => $this->store->id,
            'description' => 'Item '.str()->random(5),
            'category' => 'Test',
            'grade' => 'A',
            'unit' => 'yard',
            'is_raw' => false,
            'unit_cost' => '400.000000',
            'suggested_price' => '1000.00',
            'current_market_price' => '1000.00',
            'approval_status' => 'approved',
            'created_by' => $this->user->id,
        ]);

        $sale = StockSale::query()->create([
            'store_id' => $this->store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => '10000.00',
            'sold_at' => '2026-12-10 10:00:00',
            'created_by' => $this->user->id,
        ]);

        StockSaleItem::query()->create([
            'stock_sale_id' => $sale->id,
            'stock_item_id' => $item->id,
            'quantity' => '10.000',
            'unit_selling_price' => '1000.00',
            'line_total' => '10000.00',
            'unit_cost_snapshot' => '400.000000',
            'line_cost_snapshot' => '4000.00',
        ]);

        StockSalePayment::query()->create([
            'stock_sale_id' => $sale->id,
            'amount' => '10000.00',
            'tip_amount' => '0.00',
            'payment_method' => 'cash',
            'paid_at' => '2026-12-10 10:00:00',
            'received_by' => $this->user->id,
        ]);
    }

    private function expense(string $category, string $amount): void
    {
        StoreExpense::query()->create([
            'store_id' => $this->store->id,
            'store_daily_cash_record_id' => $this->recordId,
            'amount' => $amount,
            'category' => $category,
            'payment_method' => 'cash',
            'description' => 'x',
            'recorded_by' => $this->user->id,
        ]);
    }

    private function cycle(): array
    {
        return [
            'ready' => true,
            'cycle_number' => 1,
            'from' => '2026-12-01',
            'to' => '2026-12-31',
            'days' => 6,
            'unclosed_in_span' => [],
        ];
    }

    private function mixedExpenses(): void
    {
        $this->expense('transportation', '1000.00');
        $this->expense('staff_expenses', '500.00');
        $this->expense(StoreExpense::CATEGORY_GOODS_PURCHASE, '75000.00');
        $this->expense(StoreExpense::CATEGORY_DEBT_REPAYMENT, '20000.00');
    }

    public function test_net_profit_carries_the_expense_breakdown(): void
    {
        $this->mixedExpenses();

        $result = StoreNetProfit::forRange($this->store, '2026-12-01', '2026-12-31');

        $this->assertSame('96500.00', $result['expenses']['total']);
        $this->assertSame('1500.00', $result['expenses']['operating']);
        $this->assertSame('75000.00', $result['expenses']['goods_purchase']);
        $this->assertSame('20000.00', $result['expenses']['debt_repayment']);
        $this->assertSame('1000.00', $result['expenses']['by_category']['transportation']);
        $this->assertSame('4500.00', $result['net_profit']);
    }

    public function test_the_aggregator_combines_the_breakdown(): void
    {
        $this->mixedExpenses();

        $calc = (new ArbitrageProfitAggregator($this->cycle()))->calculate();
        $summary = $calc['expense_summary'];

        $this->assertSame('6000.00', $summary['collected_margin']);
        $this->assertSame('96500.00', $summary['total']);
        $this->assertSame('1500.00', $summary['operating']);
        $this->assertSame('75000.00', $summary['goods_purchase']);
        $this->assertSame('500.00', $summary['by_category']['staff_expenses']);
        $this->assertSame('75000.00', $calc['stores'][0]['expenses']['goods_purchase']);
        $this->assertSame('4500.00', $calc['total_net_profit']);
    }

    public function test_the_plan_shows_how_much_running_costs_reduced_the_pool(): void
    {
        $this->mixedExpenses();

        $calc = ArbitrageCyclePlan::build($this->cycle())['calculation'];

        $this->assertSame('225.00', $calc['pool_amount']);
        $this->assertSame('1500.00', $calc['expense_effect']['operating_expenses']);
        $this->assertSame('6000.00', $calc['expense_effect']['net_profit_without_expenses']);
        $this->assertSame('300.00', $calc['expense_effect']['pool_without_expenses']);
        $this->assertSame('75.00', $calc['expense_effect']['pool_reduction']);
    }

    public function test_goods_and_debt_spending_alone_have_no_effect_on_the_pool(): void
    {
        $this->expense(StoreExpense::CATEGORY_GOODS_PURCHASE, '50000.00');
        $this->expense(StoreExpense::CATEGORY_DEBT_REPAYMENT, '30000.00');

        $calc = ArbitrageCyclePlan::build($this->cycle())['calculation'];

        $this->assertSame('300.00', $calc['pool_amount']);
        $this->assertSame('0.00', $calc['expense_effect']['operating_expenses']);
        $this->assertSame('0.00', $calc['expense_effect']['pool_reduction']);
    }
}
