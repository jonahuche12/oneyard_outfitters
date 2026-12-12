<?php

namespace Tests\Feature\Stores;

use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyReserve;
use App\Models\User;
use App\Support\Stores\StoreDailyReserveCalculator;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class StoreDailyReserveCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'stores.timezone' => 'Africa/Lagos',
            'stores.daily_reserve_rate' => 0.01,
            'stores.daily_reserve_start_date' => null,
        ]);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->store = $this->makeStore();
    }

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Reserve Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('RS###??')),
            'is_active' => true,
        ]);
    }

    private function record(Store $store, string $date): StoreDailyCashRecord
    {
        $id = DB::table('store_daily_cash_records')->insertGetId([
            'store_id' => $store->id,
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

        return StoreDailyCashRecord::query()->findOrFail($id);
    }

    private function sale(Store $store, string $total, string $soldAtUtc = '2026-12-10 10:00:00'): void
    {
        StockSale::query()->create([
            'store_id' => $store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => $total,
            'sold_at' => $soldAtUtc,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_each_thousand_adds_ten_naira_and_smaller_sales_are_calculated_properly(): void
    {
        $record = $this->record($this->store, '2026-12-10');

        $this->sale($this->store, '1000.00');
        $this->sale($this->store, '500.00');
        $this->sale($this->store, '350.00');

        $result = StoreDailyReserveCalculator::forRecord($record);

        $this->assertTrue($result['applies']);
        $this->assertSame(3, $result['sales_count']);
        $this->assertSame('1850.00', $result['sales_total']);
        $this->assertSame('0.0100', $result['rate']);
        $this->assertSame('18.50', $result['amount']);
    }

    public function test_every_sale_is_rounded_half_up_to_the_cent(): void
    {
        $cases = [
            '1000.00' => '10.00',
            '99.50' => '1.00',
            '33.33' => '0.33',
            '0.40' => '0.00',
            '2500.55' => '25.01',
            '10.00' => '0.10',
        ];

        foreach ($cases as $total => $expected) {
            $store = $this->makeStore();
            $record = $this->record($store, '2026-12-10');
            $this->sale($store, $total);

            $this->assertSame($expected, StoreDailyReserveCalculator::forRecord($record)['amount'], "sale of {$total}");
        }
    }

    public function test_rounding_happens_per_sale_not_on_the_day_total(): void
    {
        $record = $this->record($this->store, '2026-12-10');

        $this->sale($this->store, '99.50');
        $this->sale($this->store, '99.50');
        $this->sale($this->store, '99.50');

        $this->assertSame('3.00', StoreDailyReserveCalculator::forRecord($record)['amount']);
    }

    public function test_a_sale_belongs_to_its_lagos_day(): void
    {
        $tenth = $this->record($this->store, '2026-12-10');
        $eleventh = $this->record($this->store, '2026-12-11');

        // 23:30 UTC on the 10th is 00:30 on the 11th in Lagos.
        $this->sale($this->store, '1000.00', '2026-12-10 23:30:00');
        $this->sale($this->store, '2000.00', '2026-12-10 22:30:00');

        $this->assertSame('20.00', StoreDailyReserveCalculator::forRecord($tenth)['amount']);
        $this->assertSame('10.00', StoreDailyReserveCalculator::forRecord($eleventh)['amount']);
    }

    public function test_other_stores_and_other_days_are_ignored(): void
    {
        $record = $this->record($this->store, '2026-12-10');

        $other = $this->makeStore();
        $this->sale($other, '5000.00');
        $this->sale($this->store, '1000.00', '2026-12-12 10:00:00');
        $this->sale($this->store, '1000.00');

        $result = StoreDailyReserveCalculator::forRecord($record);

        $this->assertSame(1, $result['sales_count']);
        $this->assertSame('10.00', $result['amount']);
    }

    public function test_the_rate_comes_from_config_and_is_reported(): void
    {
        config(['stores.daily_reserve_rate' => 0.02]);

        $record = $this->record($this->store, '2026-12-10');
        $this->sale($this->store, '1000.00');

        $result = StoreDailyReserveCalculator::forRecord($record);

        $this->assertSame('0.0200', $result['rate']);
        $this->assertSame('20.00', $result['amount']);
    }

    public function test_days_before_the_start_date_create_no_reserve(): void
    {
        config(['stores.daily_reserve_start_date' => '2026-12-11']);

        $before = $this->record($this->store, '2026-12-10');
        $this->sale($this->store, '1000.00');

        $result = StoreDailyReserveCalculator::forRecord($before);

        $this->assertFalse($result['applies']);
        $this->assertSame('0.00', $result['amount']);
        $this->assertTrue(StoreDailyReserveCalculator::applies('2026-12-11'));
    }

    public function test_a_day_without_sales_gives_zero(): void
    {
        $result = StoreDailyReserveCalculator::forRecord($this->record($this->store, '2026-12-10'));

        $this->assertSame(0, $result['sales_count']);
        $this->assertSame('0.00', $result['amount']);
    }

    private function reserve(StoreDailyCashRecord $record, array $overrides = []): StoreDailyReserve
    {
        return StoreDailyReserve::query()->create(array_merge([
            'store_id' => $record->store_id,
            'store_daily_cash_record_id' => $record->id,
            'business_date' => $record->business_date->toDateString(),
            'sales_count' => 1,
            'sales_total' => '1000.00',
            'rate' => '0.0100',
            'amount' => '10.00',
            'status' => StoreDailyReserve::STATUS_PENDING,
        ], $overrides));
    }

    public function test_a_pending_reserve_can_be_refreshed_or_removed(): void
    {
        $reserve = $this->reserve($this->record($this->store, '2026-12-10'));

        $reserve->update(['amount' => '12.00']);
        $this->assertSame('12.00', $reserve->fresh()->amount);

        $reserve->delete();
        $this->assertDatabaseCount('store_daily_reserves', 0);
    }

    public function test_a_confirmed_reserve_never_changes(): void
    {
        $reserve = $this->reserve($this->record($this->store, '2026-12-10'), [
            'status' => StoreDailyReserve::STATUS_CONFIRMED,
            'confirmed_by' => $this->user->id,
            'confirmed_at' => now(),
        ]);

        try {
            $reserve->update(['amount' => '99.00']);
            $this->fail('A confirmed reserve must not be updatable.');
        } catch (LogicException $e) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $reserve->delete();
    }

    public function test_there_is_one_reserve_per_business_day(): void
    {
        $record = $this->record($this->store, '2026-12-10');
        $this->reserve($record);

        $this->expectException(QueryException::class);
        $this->reserve($record);
    }
}
