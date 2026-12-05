<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyCashReopen;
use App\Models\StoreRemittance;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreReopenDayGuardsTest extends TestCase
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

        $this->store = Store::query()->create(['name' => 'Guard Store', 'code' => 'GRD01', 'is_active' => true]);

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

    private function remittance(string $status): StoreRemittance
    {
        $reviewed = $status === StoreRemittance::STATUS_PENDING ? [] : [
            'reviewed_by' => User::factory()->create(['is_active' => true])->id,
            'reviewed_at' => now(),
            'review_reason' => $status === StoreRemittance::STATUS_REJECTED ? 'Money was not received.' : null,
        ];

        return StoreRemittance::query()->create(array_merge([
            'store_id' => $this->store->id,
            'store_daily_cash_record_id' => $this->record->id,
            'business_date' => '2026-12-06',
            'amount_cash' => '100.00',
            'amount_bank' => '0.00',
            'method' => StoreRemittance::METHOD_CASH_HANDOVER,
            'status' => $status,
            'submitted_by' => $this->coordinator->id,
            'submitted_at' => now(),
        ], $reviewed));
    }

    private function reopen()
    {
        return $this->actingAs($this->coordinator)->post(
            route('stores.daily-cash.reopen', [$this->store, $this->record]),
            ['reason' => 'Counted wrongly; need to correct the figures.']
        );
    }

    public function test_a_pending_remittance_blocks_the_reopen(): void
    {
        $this->remittance(StoreRemittance::STATUS_PENDING);

        $this->reopen()->assertSessionHasErrors('reopen');

        $this->assertNotNull($this->record->fresh()->closed_by);
        $this->assertSame(0, StoreDailyCashReopen::query()->count());
    }

    public function test_a_confirmed_remittance_blocks_the_reopen(): void
    {
        $this->remittance(StoreRemittance::STATUS_CONFIRMED);

        $this->reopen()->assertSessionHasErrors('reopen');

        $this->assertNotNull($this->record->fresh()->closed_by);
    }

    public function test_a_rejected_remittance_does_not_block_the_reopen(): void
    {
        $this->remittance(StoreRemittance::STATUS_REJECTED);

        $this->reopen()->assertSessionHasNoErrors();

        $this->assertNull($this->record->fresh()->closed_by);
        $this->assertSame(1, StoreDailyCashReopen::query()->count());
    }
}
