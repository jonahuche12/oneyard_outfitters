<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyCashReopen;
use App\Models\StorePoolCycle;
use App\Models\StorePoolCycleDay;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreReopenDayPoolGuardTest extends TestCase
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

        $this->store = Store::query()->create(['name' => 'Pool Guard', 'code' => 'PLG01', 'is_active' => true]);

        $this->coordinator = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $this->coordinator->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => '2026-12-01 00:00:00',
        ]);

        $this->record = $this->closedRecord($this->store, '2026-12-06');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function closedRecord(Store $store, string $date): StoreDailyCashRecord
    {
        return StoreDailyCashRecord::query()->create([
            'store_id' => $store->id,
            'business_date' => $date,
            'opening_cash' => '1000.00',
            'opening_bank' => '500.00',
            'opened_by' => $this->coordinator->id,
            'closing_cash' => '900.00',
            'closing_bank' => '700.00',
            'closed_by' => $this->coordinator->id,
            'closed_at' => now(),
        ]);
    }

    private function cycleWith(Store $store, StoreDailyCashRecord $record): void
    {
        $cycle = StorePoolCycle::query()->create([
            'store_id' => $store->id,
            'cycle_number' => 1,
            'start_date' => $record->business_date->toDateString(),
            'end_date' => $record->business_date->toDateString(),
            'status' => 'finalized',
        ]);

        StorePoolCycleDay::query()->create([
            'store_pool_cycle_id' => $cycle->id,
            'store_daily_cash_record_id' => $record->id,
            'business_date' => $record->business_date->toDateString(),
        ]);
    }

    private function reopen()
    {
        return $this->actingAs($this->coordinator)->post(
            route('stores.daily-cash.reopen', [$this->store, $this->record]),
            ['reason' => 'Counted wrongly; need to correct the figures.']
        );
    }

    public function test_a_day_inside_a_finalized_pool_cycle_cannot_be_reopened(): void
    {
        $this->cycleWith($this->store, $this->record);

        $this->reopen()->assertSessionHasErrors('reopen');

        $this->assertNotNull($this->record->fresh()->closed_by);
        $this->assertSame(0, StoreDailyCashReopen::query()->count());
    }

    public function test_another_stores_pool_cycle_does_not_block_the_reopen(): void
    {
        $other = Store::query()->create(['name' => 'Other Pool', 'code' => 'PLG02', 'is_active' => true]);
        $otherRecord = $this->closedRecord($other, '2026-12-06');
        $this->cycleWith($other, $otherRecord);

        $this->reopen()->assertSessionHasNoErrors();

        $this->assertNull($this->record->fresh()->closed_by);
    }
}
