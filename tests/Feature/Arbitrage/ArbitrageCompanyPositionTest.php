<?php

namespace Tests\Feature\Arbitrage;

use App\Models\StockItem;
use App\Models\Store;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageCompanyPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArbitrageCompanyPositionTest extends TestCase
{
    use RefreshDatabase;

    private const AS_OF = '2026-12-10';

    private User $user;
    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.rules.cover_threshold' => 1.25, 'stores.timezone' => 'Africa/Lagos']);
        $this->user = User::factory()->create(['is_active' => true]);
    }

    private function position(): array
    {
        return (new ArbitrageCompanyPosition(self::AS_OF))->calculate();
    }

    private function store(): Store
    {
        $this->n++;

        return Store::query()->create(['name' => 'Store '.$this->n, 'code' => 'POS'.$this->n, 'is_active' => true]);
    }

    private function level(Store $store, string $value, string $quarantineValue = '0.00'): void
    {
        $item = StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Item '.str()->random(5),
            'category' => 'Test',
            'grade' => 'A',
            'unit' => 'yard',
            'is_raw' => false,
            'unit_cost' => '10.000000',
            'approval_status' => 'approved',
            'created_by' => $this->user->id,
        ]);

        DB::table('stock_levels')->insert([
            'stock_item_id' => $item->id,
            'store_id' => $store->id,
            'quantity' => '10.000',
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => $value,
            'quarantine_value' => $quarantineValue,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function sale(Store $store, string $total, ?string $paid = null, string $tip = '0.00'): void
    {
        $saleId = DB::table('stock_sales')->insertGetId([
            'store_id' => $store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => $total,
            'sold_at' => '2026-12-05 10:00:00',
            'created_by' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($paid !== null) {
            DB::table('stock_sale_payments')->insert([
                'stock_sale_id' => $saleId,
                'amount' => $paid,
                'tip_amount' => $tip,
                'payment_method' => 'cash',
                'paid_at' => '2026-12-05 10:00:00',
                'received_by' => $this->user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /** Returns the daily record id. A closed day has counted balances; an open day has none. */
    private function day(Store $store, string $date, ?string $cash = null, ?string $bank = null): int
    {
        $closed = $cash !== null;

        return DB::table('store_daily_cash_records')->insertGetId([
            'store_id' => $store->id,
            'business_date' => $date,
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => $closed ? $cash : null,
            'closing_bank' => $closed ? ($bank ?? '0.00') : null,
            'opened_by' => $this->user->id,
            'closed_by' => $closed ? $this->user->id : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function remittance(Store $store, int $dayId, string $date, string $cash, string $bank, string $status): void
    {
        DB::table('store_remittances')->insert([
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $dayId,
            'business_date' => $date,
            'amount_cash' => $cash,
            'amount_bank' => $bank,
            'method' => 'bank_transfer',
            'status' => $status,
            'submitted_by' => $this->user->id,
            'submitted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function offer(Store $store, string $status, string $amount, string $repayable, string $commission = '0.00'): int
    {
        return DB::table('store_credit_offers')->insertGetId([
            'store_id' => $store->id,
            'created_by' => $this->user->id,
            'status' => $status,
            'amount' => $amount,
            'commission_amount' => $commission,
            'repayable_amount' => $repayable,
            'due_date' => '2026-12-31',
            'person_name' => 'Test Person',
            'person_phone' => '08000000000',
            'phone_normalized' => '2348000000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function principal(User $user, string $amount, string $effectiveAfter, string $type = 'deposit'): void
    {
        DB::table('arbitrage_principal_entries')->insert([
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'effective_after' => $effectiveAfter,
            'created_at' => now(),
        ]);
    }

    public function test_a_single_store_gives_the_expected_ratio(): void
    {
        $store = $this->store();
        $this->level($store, '1000.00');
        $this->sale($store, '1000.00', '500.00');
        $this->day($store, '2026-12-08', '2000.00', '0.00');
        DB::table('store_debts')->insert([
            'store_id' => $store->id, 'created_by' => $this->user->id, 'status' => 'open',
            'creditor_name' => 'Supplier', 'creditor_phone' => '0800', 'amount' => '300.00',
            'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
        ]);
        $this->principal($this->user, '2000.00', '2026-12-01');

        $p = $this->position();

        $this->assertSame('3500.00', $p['assets']);
        $this->assertSame('2300.00', $p['liabilities']);
        $this->assertSame('1.5217', $p['cover_ratio']);
        $this->assertTrue($p['meets_threshold']);
    }

    public function test_a_ratio_below_the_threshold_is_flagged(): void
    {
        $store = $this->store();
        $this->level($store, '100.00');
        $this->principal($this->user, '1000.00', '2026-12-01');

        $p = $this->position();

        $this->assertSame('0.1000', $p['cover_ratio']);
        $this->assertFalse($p['meets_threshold']);
    }

    public function test_quarantined_stock_is_excluded(): void
    {
        $this->level($this->store(), '800.00', '200.00');

        $this->assertSame('800.00', $this->position()['stock']);
    }

    public function test_a_part_paid_sale_counts_only_its_unpaid_balance_and_tips_do_not_reduce_it(): void
    {
        $store = $this->store();
        $this->sale($store, '1000.00', '400.00', '100.00');
        $this->sale($store, '700.00', '700.00');

        $this->assertSame('600.00', $this->position()['sale_receivables']);
    }

    public function test_credit_counts_the_remaining_repayable_amount_with_commission_shown_separately(): void
    {
        $store = $this->store();
        $dayId = $this->day($store, '2026-12-08', '0.00', '0.00');
        $offerId = $this->offer($store, 'dispatched', '1000.00', '1100.00', '100.00');
        $this->offer($store, 'awaiting_person', '5000.00', '5500.00', '500.00');

        DB::table('store_credit_repayments')->insert([
            'store_credit_offer_id' => $offerId,
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $dayId,
            'amount' => '550.00',
            'method' => 'cash',
            'recorded_by' => $this->user->id,
            'paid_at' => '2026-12-08 10:00:00',
            'created_at' => now(),
        ]);

        $p = $this->position();

        $this->assertSame('550.00', $p['credit_receivables']);
        $this->assertSame('50.00', $p['credit_commission']);
    }

    public function test_only_confirmed_remittances_reduce_store_cash(): void
    {
        $store = $this->store();
        $dayId = $this->day($store, '2026-12-08', '1000.00', '500.00');
        $this->remittance($store, $dayId, '2026-12-08', '300.00', '200.00', 'confirmed');
        $this->remittance($store, $dayId, '2026-12-08', '400.00', '0.00', 'pending');
        $this->remittance($store, $dayId, '2026-12-08', '100.00', '0.00', 'rejected');

        $this->assertSame('1000.00', $this->position()['cash']);
    }

    public function test_cash_uses_the_latest_closed_day_only(): void
    {
        $store = $this->store();
        $this->day($store, '2026-12-06', '5000.00', '0.00');
        $this->day($store, '2026-12-07', '2000.00', '0.00');
        $this->day($store, '2026-12-08');

        $this->assertSame('2000.00', $this->position()['cash']);
    }

    public function test_several_stores_aggregate_and_cash_never_goes_negative_per_store(): void
    {
        $a = $this->store();
        $b = $this->store();
        $c = $this->store();
        $this->level($a, '100.00');
        $this->level($b, '250.00');
        $this->day($a, '2026-12-08', '1000.00', '0.00');
        $this->day($b, '2026-12-08', '2000.00', '0.00');
        $dayC = $this->day($c, '2026-12-08', '100.00', '0.00');
        $this->remittance($c, $dayC, '2026-12-08', '500.00', '0.00', 'confirmed');

        $p = $this->position();

        $this->assertSame('350.00', $p['stock']);
        $this->assertSame('3000.00', $p['cash']);
    }

    public function test_principal_follows_the_allocator_rule(): void
    {
        $other = User::factory()->create(['is_active' => true]);

        $this->principal($this->user, '1000.00', '2026-12-09');
        $this->principal($this->user, '500.00', self::AS_OF);          // not before the as-at date
        $this->principal($other, '300.00', '2026-12-01');
        $this->principal($other, '-500.00', '2026-12-02', 'adjustment'); // net negative: dropped

        $this->assertSame('1000.00', $this->position()['principal']);
    }

    public function test_a_zero_denominator_gives_a_null_ratio(): void
    {
        $p = $this->position();

        $this->assertNull($p['cover_ratio']);
        $this->assertTrue($p['meets_threshold']);
    }

    public function test_the_calculation_is_repeatable_and_writes_nothing(): void
    {
        $store = $this->store();
        $this->level($store, '1000.00');
        $this->day($store, '2026-12-08', '500.00', '0.00');

        $tables = ['stock_levels', 'stock_sales', 'store_daily_cash_records', 'store_remittances', 'store_debts', 'arbitrage_principal_entries'];
        $before = array_map(fn ($t) => DB::table($t)->count(), $tables);

        $first = $this->position();
        $second = $this->position();
        unset($first['computed_at'], $second['computed_at']);

        $this->assertSame($first, $second);
        $this->assertSame($before, array_map(fn ($t) => DB::table($t)->count(), $tables));
    }
}
