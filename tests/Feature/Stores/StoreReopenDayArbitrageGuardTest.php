<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyCashReopen;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreReopenDayArbitrageGuardTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $coordinator;
    private StoreDailyCashRecord $record;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-06 12:00:00');
        config(['stores.timezone' => 'Africa/Lagos']);

        $this->store = Store::query()->create(['name' => 'Arb Guard', 'code' => 'ARG01', 'is_active' => true]);

        $this->coordinator = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->coordinator->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => '2026-12-01 00:00:00',
        ]);

        $this->record = StoreDailyCashRecord::query()->create([
            'store_id' => $this->store->id,
            'business_date' => '2026-12-06',
            'opening_cash' => '1000.00',
            'opening_bank' => '500.00',
            'opened_by' => $this->coordinator->id,
            'closing_cash' => '900.00',
            'closing_bank' => '700.00',
            'closed_by' => $this->coordinator->id,
            'closed_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cycleWithDay(string $date): void
    {
        $cycleId = DB::table('arbitrage_cycles')->insertGetId([
            'cycle_number' => 1,
            'start_date' => $date,
            'end_date' => $date,
            'status' => 'finalized',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('arbitrage_cycle_days')->insert([
            'arbitrage_cycle_id' => $cycleId,
            'business_date' => $date,
            'created_at' => now(),
        ]);
    }

    private function reopen()
    {
        return $this->actingAs($this->coordinator)->post(
            route('stores.daily-cash.reopen', [$this->store, $this->record]),
            ['reason' => 'Counted wrongly; need to correct the figures.']
        );
    }

    public function test_a_day_inside_a_finalized_arbitrage_cycle_cannot_be_reopened(): void
    {
        $this->cycleWithDay('2026-12-06');

        $this->reopen()->assertSessionHasErrors('reopen');

        $this->assertNotNull($this->record->fresh()->closed_by);
        $this->assertSame(0, StoreDailyCashReopen::query()->count());
    }

    public function test_an_arbitrage_cycle_on_another_date_does_not_block_the_reopen(): void
    {
        $this->cycleWithDay('2026-12-05');

        $this->reopen()->assertSessionHasNoErrors();

        $this->assertNull($this->record->fresh()->closed_by);
    }
}
