<?php

namespace Tests\Feature\Arbitrage;

use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\StoreExpense;
use App\Models\User;
use App\Support\Arbitrage\StoreNetProfit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Arbitrage net profit counts ordinary running costs but not goods purchases or
 * debt repayments, which are the cost of running the company, not a loss.
 */
class ArbitrageExpenseExclusionTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private User $user;

    private int $recordId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.timezone' => 'Africa/Lagos']);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->store = Store::query()->create(['name' => 'Expense Store', 'code' => 'EXP01', 'is_active' => true]);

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

        $this->fullyPaidSale('10000.00', '4000.00');
    }

    /** Revenue 10,000, cost 4,000, fully collected: collected margin is 6,000. */
    private function fullyPaidSale(string $total, string $cost): void
    {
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
            'total_amount' => $total,
            'sold_at' => '2026-12-10 10:00:00',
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

        StockSalePayment::query()->create([
            'stock_sale_id' => $sale->id,
            'amount' => $total,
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

    private function profit(): array
    {
        return StoreNetProfit::forRange($this->store, '2026-12-01', '2026-12-31');
    }

    public function test_goods_purchases_and_debt_repayments_are_not_counted_but_running_costs_are(): void
    {
        $this->expense('transportation', '1000.00');
        $this->expense('staff_expenses', '500.00');
        $this->expense(StoreExpense::CATEGORY_GOODS_PURCHASE, '75000.00');
        $this->expense(StoreExpense::CATEGORY_DEBT_REPAYMENT, '20000.00');

        $result = $this->profit();

        $this->assertSame('6000.00', $result['collected_margin']);
        $this->assertSame('1500.00', $result['operating_expenses']);
        $this->assertSame('4500.00', $result['net_profit']);
    }

    public function test_every_ordinary_category_counts_as_a_running_cost(): void
    {
        $excluded = [StoreExpense::CATEGORY_GOODS_PURCHASE, StoreExpense::CATEGORY_DEBT_REPAYMENT];
        $ordinary = array_values(array_diff(StoreExpense::CATEGORIES, $excluded));

        foreach ($ordinary as $category) {
            $this->expense($category, '100.00');
        }

        $result = $this->profit();

        $this->assertContains('other', $ordinary);
        $this->assertSame(number_format(count($ordinary) * 100, 2, '.', ''), $result['operating_expenses']);
    }

    public function test_spending_on_goods_and_debts_alone_never_turns_a_profit_into_a_loss(): void
    {
        $this->expense(StoreExpense::CATEGORY_GOODS_PURCHASE, '50000.00');
        $this->expense(StoreExpense::CATEGORY_DEBT_REPAYMENT, '30000.00');

        $result = $this->profit();

        $this->assertSame('0.00', $result['operating_expenses']);
        $this->assertSame('6000.00', $result['net_profit']);
        $this->assertTrue(bccomp($result['net_profit'], '0', 2) > 0);
    }
}
