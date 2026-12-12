<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CloseUnclosedStoreDay;
use App\Actions\Stores\CreateStoreDailyReserve;
use App\Actions\Stores\ReopenStoreDay;
use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyReserve;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateStoreDailyReserveTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private User $coordinator;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'stores.timezone' => 'Africa/Lagos',
            'stores.daily_reserve_rate' => 0.01,
            'stores.daily_reserve_start_date' => null,
        ]);

        $this->store = Store::query()->create([
            'name' => 'Reserve Hook '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('RH###??')),
            'is_active' => true,
        ]);
        $this->coordinator = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->coordinator->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now()->subMinute(),
        ]);
    }

    private function record(string $date, bool $closed = true): StoreDailyCashRecord
    {
        $id = DB::table('store_daily_cash_records')->insertGetId([
            'store_id' => $this->store->id,
            'business_date' => $date,
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => $closed ? '0.00' : null,
            'closing_bank' => $closed ? '0.00' : null,
            'opened_by' => $this->coordinator->id,
            'closed_by' => $closed ? $this->coordinator->id : null,
            'closed_at' => $closed ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return StoreDailyCashRecord::query()->findOrFail($id);
    }

    private function sale(string $date, string $total): void
    {
        StockSale::query()->create([
            'store_id' => $this->store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => $total,
            'sold_at' => $date.' 12:00:00',
            'created_by' => $this->coordinator->id,
        ]);
    }

    public function test_a_closed_day_with_sales_gets_a_pending_reserve(): void
    {
        $record = $this->record('2026-12-09');
        $this->sale('2026-12-09', '1000.00');
        $this->sale('2026-12-09', '350.00');

        $reserve = app(CreateStoreDailyReserve::class)->execute($record);

        $this->assertSame('13.50', $reserve->amount);
        $this->assertSame(2, $reserve->sales_count);
        $this->assertSame(StoreDailyReserve::STATUS_PENDING, $reserve->status);
    }

    public function test_no_sales_or_a_zero_amount_creates_nothing(): void
    {
        $empty = $this->record('2026-12-08');
        $this->assertNull(app(CreateStoreDailyReserve::class)->execute($empty));

        $tiny = $this->record('2026-12-09');
        $this->sale('2026-12-09', '0.40');
        $this->assertNull(app(CreateStoreDailyReserve::class)->execute($tiny));

        $this->assertDatabaseCount('store_daily_reserves', 0);
    }

    public function test_running_it_again_refreshes_instead_of_duplicating(): void
    {
        $record = $this->record('2026-12-09');
        $this->sale('2026-12-09', '1000.00');
        app(CreateStoreDailyReserve::class)->execute($record);

        $this->sale('2026-12-09', '1000.00');
        app(CreateStoreDailyReserve::class)->execute($record);

        $this->assertDatabaseCount('store_daily_reserves', 1);
        $this->assertSame('20.00', StoreDailyReserve::query()->sole()->amount);
    }

    public function test_a_confirmed_reserve_is_left_alone(): void
    {
        $record = $this->record('2026-12-09');
        $this->sale('2026-12-09', '1000.00');
        $reserve = app(CreateStoreDailyReserve::class)->execute($record);
        DB::table('store_daily_reserves')->where('id', $reserve->id)->update([
            'status' => 'confirmed', 'confirmed_by' => $this->coordinator->id, 'confirmed_at' => now(),
        ]);

        $this->sale('2026-12-09', '5000.00');
        $result = app(CreateStoreDailyReserve::class)->execute($record);

        $this->assertSame('10.00', $result->amount);
    }

    public function test_days_before_the_start_date_create_nothing(): void
    {
        config(['stores.daily_reserve_start_date' => '2026-12-10']);
        $record = $this->record('2026-12-09');
        $this->sale('2026-12-09', '1000.00');

        $this->assertNull(app(CreateStoreDailyReserve::class)->execute($record));
    }

    public function test_the_normal_close_creates_the_reserve(): void
    {
        $today = StoreBusinessDay::today();
        $this->record($today, false);
        $this->sale($today, '2000.00');

        $this->actingAs($this->coordinator)
            ->post(route('stores.daily-cash.close', $this->store), ['closing_cash' => '10', 'closing_bank' => '10'])
            ->assertRedirect();

        $this->assertSame('20.00', StoreDailyReserve::query()->sole()->amount);
    }

    public function test_a_late_close_creates_the_reserve(): void
    {
        $record = $this->record('2026-12-01', false);
        $this->sale('2026-12-01', '3000.00');

        app(CloseUnclosedStoreDay::class)->execute($this->coordinator, $this->store, $record, [
            'closing_cash' => '10', 'closing_bank' => '10', 'reason' => 'The day was never closed.',
        ]);

        $this->assertSame('30.00', StoreDailyReserve::query()->sole()->amount);
    }

    public function test_reopening_removes_a_pending_reserve_and_closing_again_recalculates(): void
    {
        $today = StoreBusinessDay::today();
        $record = $this->record($today);
        $this->sale($today, '1000.00');
        app(CreateStoreDailyReserve::class)->execute($record);

        app(ReopenStoreDay::class)->execute($this->coordinator, $this->store, $record, ['reason' => 'A sale was missed.']);
        $this->assertDatabaseCount('store_daily_reserves', 0);

        $this->sale($today, '1000.00');
        $this->actingAs($this->coordinator)
            ->post(route('stores.daily-cash.close', $this->store), ['closing_cash' => '10', 'closing_bank' => '10']);

        $this->assertSame('20.00', StoreDailyReserve::query()->sole()->amount);
    }

    public function test_a_confirmed_reserve_blocks_the_reopen(): void
    {
        $today = StoreBusinessDay::today();
        $record = $this->record($today);
        $this->sale($today, '1000.00');
        $reserve = app(CreateStoreDailyReserve::class)->execute($record);
        DB::table('store_daily_reserves')->where('id', $reserve->id)->update([
            'status' => 'confirmed', 'confirmed_by' => $this->coordinator->id, 'confirmed_at' => now(),
        ]);

        try {
            app(ReopenStoreDay::class)->execute($this->coordinator, $this->store, $record, ['reason' => 'A sale was missed.']);
            $this->fail('A confirmed reserve must block the reopen.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reopen', $e->errors());
        }

        $this->assertNotNull($record->fresh()->closed_by);
    }
}
