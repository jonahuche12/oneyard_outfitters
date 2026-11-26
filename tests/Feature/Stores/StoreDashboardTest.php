<?php

namespace Tests\Feature\Stores;

use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\StoreExpense;
use App\Models\StoreFundAssignment;
use App\Models\StoreRemittance;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreCashMetrics;
use App\Support\Stores\StoreDashboardMetrics;
use App\Support\Stores\StoreStockAccountability;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- fixtures ----

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Dash Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('DS###??')),
            'is_active' => true,
        ]);
    }

    private function assign(Store $store, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
        ]);

        return $user;
    }

    private function item(Store $store, User $user, string $unit = 'yard'): StockItem
    {
        return StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Item '.str()->random(5),
            'category' => 'Test',
            'grade' => 'A',
            'unit' => $unit,
            'is_raw' => false,
            'unit_cost' => '1000.000000',
            'suggested_price' => '1500.00',
            'current_market_price' => '1500.00',
            'approval_status' => 'approved',
            'created_by' => $user->id,
        ]);
    }

    /** @param array<int, array{item: StockItem, qty: string, total: string, cost: ?string}> $lines */
    private function sale(Store $store, User $user, string $soldAtUtc, array $lines, array $payments = []): StockSale
    {
        $total = '0.00';
        foreach ($lines as $line) {
            $total = bcadd($total, $line['total'], 2);
        }

        $sale = StockSale::query()->create([
            'store_id' => $store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => $total,
            'sold_at' => $soldAtUtc,
            'created_by' => $user->id,
        ]);

        foreach ($lines as $line) {
            StockSaleItem::query()->create([
                'stock_sale_id' => $sale->id,
                'stock_item_id' => $line['item']->id,
                'quantity' => $line['qty'],
                'unit_selling_price' => bcdiv($line['total'], $line['qty'], 2),
                'line_total' => $line['total'],
                'unit_cost_snapshot' => $line['cost'] === null ? null : bcdiv($line['cost'], $line['qty'], 6),
                'line_cost_snapshot' => $line['cost'],
            ]);
        }

        foreach ($payments as $payment) {
            StockSalePayment::query()->create([
                'stock_sale_id' => $sale->id,
                'amount' => $payment['amount'],
                'tip_amount' => $payment['tip'] ?? '0.00',
                'payment_method' => $payment['method'] ?? 'cash',
                'paid_at' => $payment['at'] ?? $soldAtUtc,
                'received_by' => $user->id,
            ]);
        }

        return $sale;
    }

    private function movement(Store $store, StockItem $item, User $user, string $type, string $qty): void
    {
        StockMovement::query()->create([
            'stock_item_id' => $item->id,
            'store_id' => $store->id,
            'type' => $type,
            'quantity' => $qty,
            'unit_cost' => '1000.000000',
            'movement_value' => bcmul($qty, '1000', 2),
            'source_type' => StockItem::class,
            'source_id' => $item->id,
            'reason' => 'test',
            'created_by' => $user->id,
        ]);
    }

    // ---- performance ----

    public function test_period_boundaries_use_lagos_days(): void
    {
        $store = $this->makeStore();
        $user = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $item = $this->item($store, $user);

        // 23:30 UTC on the 10th is 00:30 on the 11th in Lagos.
        $this->sale($store, $user, '2026-03-10 23:30:00', [
            ['item' => $item, 'qty' => '1', 'total' => '1000.00', 'cost' => '600.00'],
        ]);

        $on11 = (new StoreDashboardMetrics($store, '2026-03-11', '2026-03-11'))->performance();
        $on10 = (new StoreDashboardMetrics($store, '2026-03-10', '2026-03-10'))->performance();

        $this->assertSame('1000.00', $on11['revenue']);
        $this->assertSame('1000.00', $on11['revenue_by_day']['2026-03-11']);
        $this->assertSame('0.00', $on10['revenue']);
    }

    public function test_receivables_exclude_tips_and_collections_are_separate(): void
    {
        $store = $this->makeStore();
        $user = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $item = $this->item($store, $user);

        $this->sale($store, $user, '2026-03-10 10:00:00', [
            ['item' => $item, 'qty' => '1', 'total' => '1000.00', 'cost' => '600.00'],
        ], [['amount' => '600.00', 'tip' => '50.00']]);

        $result = (new StoreDashboardMetrics($store, '2026-03-01', '2026-03-31'))->performance();

        $this->assertSame('600.00', $result['collections']);
        $this->assertSame('50.00', $result['tips']);
        $this->assertSame('400.00', $result['receivables']['total']);
        $this->assertSame(1, $result['receivables']['count']);
    }

    public function test_units_are_never_mixed_and_margin_ignores_uncosted_lines(): void
    {
        $store = $this->makeStore();
        $user = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $yard = $this->item($store, $user, 'yard');
        $kg = $this->item($store, $user, 'kg');

        $this->sale($store, $user, '2026-03-10 10:00:00', [
            ['item' => $yard, 'qty' => '10', 'total' => '1000.00', 'cost' => '600.00'],
            ['item' => $kg, 'qty' => '5', 'total' => '500.00', 'cost' => null],
        ]);

        $result = (new StoreDashboardMetrics($store, '2026-03-01', '2026-03-31'))->performance();
        $units = collect($result['units_by_type'])->keyBy('unit');

        $this->assertCount(2, $units);
        $this->assertSame('10.000', $units['yard']['quantity']);
        $this->assertSame('5.000', $units['kg']['quantity']);
        $this->assertSame('1500.00', $result['revenue']);
        $this->assertSame('400.00', $result['gross_margin']);
        $this->assertSame(1, $result['uncosted_lines']);
    }

    public function test_expenses_separate_goods_purchases_from_operating_costs(): void
    {
        $store = $this->makeStore();
        $user = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $record = $store->dailyCashRecords()->create([
            'business_date' => '2026-03-10', 'opening_cash' => '0.00', 'opening_bank' => '0.00', 'opened_by' => $user->id,
        ]);

        foreach ([['transportation', '1000.00'], ['goods_purchase', '9000.00']] as [$category, $amount]) {
            StoreExpense::query()->create([
                'store_id' => $store->id, 'store_daily_cash_record_id' => $record->id, 'amount' => $amount,
                'category' => $category, 'payment_method' => 'cash', 'description' => 'x', 'recorded_by' => $user->id,
            ]);
        }

        $expenses = (new StoreDashboardMetrics($store, '2026-03-01', '2026-03-31'))->expenses();

        $this->assertSame('10000.00', $expenses['total']);
        $this->assertSame('1000.00', $expenses['operating']);
        $this->assertSame('9000.00', $expenses['goods_purchase']);
    }

    // ---- cash ----

    public function test_reconciliation_counts_funds_confirmed_after_opening_only(): void
    {
        $store = $this->makeStore();
        $user = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $item = $this->item($store, $user);

        $record = $store->dailyCashRecords()->create([
            'business_date' => '2026-03-10',
            'opening_cash' => '1000.00', 'opening_bank' => '0.00',
            'assigned_opening_cash' => '100.00', 'assigned_opening_bank' => '0.00',
            'closing_cash' => '1300.00', 'closing_bank' => '0.00',
            'opened_by' => $user->id, 'closed_by' => $user->id,
        ]);

        $this->sale($store, $user, '2026-03-10 12:00:00', [
            ['item' => $item, 'qty' => '1', 'total' => '500.00', 'cost' => '300.00'],
        ], [['amount' => '500.00', 'method' => 'cash']]);

        StoreFundAssignment::query()->create([
            'store_id' => $store->id, 'store_daily_cash_record_id' => $record->id, 'business_date' => '2026-03-10',
            'source' => 'direct_assignment', 'purpose' => 'daily_transactions', 'status' => 'confirmed',
            'requested_cash' => '130.00', 'requested_bank' => '0.00', 'sent_cash' => '130.00', 'sent_bank' => '0.00',
            'requested_by' => $user->id,
        ]);

        StoreExpense::query()->create([
            'store_id' => $store->id, 'store_daily_cash_record_id' => $record->id, 'amount' => '200.00',
            'category' => 'transportation', 'payment_method' => 'cash', 'description' => 'x', 'recorded_by' => $user->id,
        ]);

        $row = (new StoreCashMetrics($store, '2026-03-01', '2026-03-31'))->reconciliation()[0];

        $this->assertSame('30.00', $row['funds_after_opening_cash']);
        $this->assertSame('500.00', $row['collected_cash']);
        $this->assertSame('1330.00', $row['expected_total']);
        $this->assertSame('1300.00', $row['counted_total']);
        $this->assertSame('-30.00', $row['variance']);
    }

    public function test_remittance_is_overdue_until_the_counted_balance_is_confirmed(): void
    {
        Carbon::setTestNow('2026-11-26 10:00:00');

        $store = $this->makeStore();
        $user = $this->assign($store, StoreStaff::ROLE_COORDINATOR);

        $record = $store->dailyCashRecords()->create([
            'business_date' => '2026-11-23',
            'opening_cash' => '0.00', 'opening_bank' => '0.00',
            'closing_cash' => '0.00', 'closing_bank' => '75800.00',
            'opened_by' => $user->id, 'closed_by' => $user->id,
        ]);
        $store->dailyCashRecords()->create([
            'business_date' => '2026-11-20', 'opening_cash' => '0.00', 'opening_bank' => '0.00', 'opened_by' => $user->id,
        ]);

        $status = (new StoreCashMetrics($store, '2026-11-01', '2026-11-26'))->remittanceStatus();

        $this->assertSame('75800.00', $status['latest']['still_to_submit']);
        $this->assertSame(3, $status['latest']['days_since_close']);
        $this->assertTrue($status['latest']['overdue']);
        $this->assertSame(['2026-11-20'], $status['unclosed_past_days']);

        StoreRemittance::query()->create([
            'store_id' => $store->id, 'store_daily_cash_record_id' => $record->id, 'business_date' => '2026-11-23',
            'amount_cash' => '0.00', 'amount_bank' => '75800.00', 'method' => 'bank_transfer',
            'status' => 'confirmed', 'submitted_by' => $user->id, 'submitted_at' => now(),
        ]);

        $after = (new StoreCashMetrics($store, '2026-11-01', '2026-11-26'))->remittanceStatus();

        $this->assertSame('0.00', $after['latest']['still_to_submit']);
        $this->assertFalse($after['latest']['overdue']);
    }

    // ---- stock ----

    public function test_stock_accountability_reads_direction_from_the_movement_type(): void
    {
        $store = $this->makeStore();
        $user = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $item = $this->item($store, $user);

        $this->movement($store, $item, $user, 'opening_stock', '250.000');
        $this->movement($store, $item, $user, 'manual_addition', '53.000');
        $this->movement($store, $item, $user, 'consignment_out', '35.000');
        $this->movement($store, $item, $user, 'sale_out', '122.000');

        $level = StockLevel::query()->create([
            'stock_item_id' => $item->id, 'store_id' => $store->id, 'quantity' => '146.000',
            'quantity_quarantined' => '0.000', 'average_unit_cost' => '1000.000000',
            'inventory_value' => '146000.00', 'quarantine_value' => '0.00',
        ]);

        $balanced = (new StoreStockAccountability($store))->items();
        $this->assertSame(0, $balanced['unexplained_items']);
        $this->assertSame('146.000', $balanced['items'][0]['computed_available']);
        $this->assertTrue($balanced['items'][0]['balanced']);

        $level->quantity = '140.000';
        $level->save();

        $differs = (new StoreStockAccountability($store))->items();
        $this->assertSame(1, $differs['unexplained_items']);
        $this->assertSame('-6.000', $differs['items'][0]['difference']);
    }

    // ---- page ----

    public function test_coordinator_sees_the_dashboard_and_assistant_does_not(): void
    {
        $store = $this->makeStore();
        $coordinator = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->assign($store, StoreStaff::ROLE_ASSISTANT);
        $item = $this->item($store, $coordinator);

        $this->sale($store, $coordinator, now()->subHour()->format('Y-m-d H:i:s'), [
            ['item' => $item, 'qty' => '2', 'total' => '2000.00', 'cost' => '1200.00'],
        ], [['amount' => '1500.00']]);

        $this->actingAs($coordinator)
            ->get(route('stores.dashboard', $store))
            ->assertOk()
            ->assertSee('Store dashboard')
            ->assertSee('Remittance to finance');

        $this->actingAs($assistant)
            ->get(route('stores.dashboard', $store))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_and_a_reversed_period_is_rejected(): void
    {
        $store = $this->makeStore();
        $coordinator = $this->assign($store, StoreStaff::ROLE_COORDINATOR);

        $this->get(route('stores.dashboard', $store))->assertRedirect(route('login'));

        $this->actingAs($coordinator)
            ->get(route('stores.dashboard', ['store' => $store, 'from' => '2026-03-10', 'to' => '2026-03-01']))
            ->assertSessionHasErrors('to');
    }
}
