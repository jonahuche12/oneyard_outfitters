<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreLateCloseTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 12:00:00');
        config(['stores.timezone' => 'Africa/Lagos']);

        $this->store = Store::query()->create(['name' => 'Late Store', 'code' => 'LAT01', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(string $role, ?Store $store = null): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => ($store ?? $this->store)->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => '2026-11-01 00:00:00',
        ]);

        return $user;
    }

    private function openRecord(string $date, ?Store $store = null): StoreDailyCashRecord
    {
        $opener = User::factory()->create(['is_active' => true]);

        return StoreDailyCashRecord::query()->create([
            'store_id' => ($store ?? $this->store)->id,
            'business_date' => $date,
            'opening_cash' => '1000.00',
            'opening_bank' => '500.00',
            'opened_by' => $opener->id,
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'closing_cash' => '800.00',
            'closing_bank' => '600.00',
            'reason' => 'Forgot to close that evening; counted next morning.',
        ], $override);
    }

    private function closePast(User $user, StoreDailyCashRecord $record, array $data = [], ?Store $store = null)
    {
        return $this->actingAs($user)->post(
            route('stores.daily-cash.close-past', [$store ?? $this->store, $record]),
            $this->payload($data)
        );
    }

    public function test_coordinator_closes_an_earlier_day_and_it_is_flagged_late(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->openRecord('2026-11-20');

        $this->closePast($coordinator, $record)
            ->assertRedirect(route('stores.show', $this->store))
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertSame($coordinator->id, $record->closed_by);
        $this->assertSame('800.00', $record->closing_cash);
        $this->assertSame('600.00', $record->closing_bank);
        $this->assertTrue($record->closed_late);
        $this->assertNotNull($record->closed_at);
        $this->assertSame('Forgot to close that evening; counted next morning.', $record->close_note);
    }

    public function test_assistant_and_outsiders_are_refused(): void
    {
        $record = $this->openRecord('2026-11-20');

        $this->closePast($this->member(StoreStaff::ROLE_ASSISTANT), $record)->assertForbidden();
        $this->closePast(User::factory()->create(['is_active' => true]), $record)->assertForbidden();

        $other = Store::query()->create(['name' => 'Other', 'code' => 'OTH01', 'is_active' => true]);
        $this->closePast($this->member(StoreStaff::ROLE_COORDINATOR, $other), $record)->assertForbidden();

        $this->assertNull($record->fresh()->closed_by);
    }

    public function test_a_record_from_another_store_is_not_found(): void
    {
        $other = Store::query()->create(['name' => 'Other', 'code' => 'OTH02', 'is_active' => true]);
        $foreign = $this->openRecord('2026-11-20', $other);

        $this->closePast($this->member(StoreStaff::ROLE_COORDINATOR), $foreign)->assertNotFound();
    }

    public function test_an_already_closed_day_cannot_be_closed_again(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->openRecord('2026-11-20');

        $this->closePast($coordinator, $record);

        $this->closePast($coordinator, $record, ['closing_cash' => '1.00'])
            ->assertSessionHasErrors('closing_cash');

        $this->assertSame('800.00', $record->fresh()->closing_cash);
    }

    public function test_todays_day_cannot_be_closed_late(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->openRecord('2026-11-26');

        $this->closePast($coordinator, $record)->assertSessionHasErrors('closing_cash');

        $this->assertNull($record->fresh()->closed_by);
    }

    public function test_the_lagos_day_decides_what_counts_as_earlier(): void
    {
        // 23:30 UTC on 26 Nov is 00:30 on 27 Nov in Lagos, so 26 Nov is now an earlier day.
        Carbon::setTestNow('2026-11-26 23:30:00');

        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->openRecord('2026-11-26');

        $this->closePast($coordinator, $record)->assertSessionHasNoErrors();

        $this->assertTrue($record->fresh()->closed_late);
    }

    public function test_invalid_figures_and_short_reasons_are_rejected(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->openRecord('2026-11-20');

        $this->closePast($coordinator, $record, ['closing_cash' => '-5'])->assertSessionHasErrors('closing_cash');
        $this->closePast($coordinator, $record, ['closing_bank' => '1.234'])->assertSessionHasErrors('closing_bank');
        $this->closePast($coordinator, $record, ['closing_cash' => ''])->assertSessionHasErrors('closing_cash');
        $this->closePast($coordinator, $record, ['reason' => 'too short'])->assertSessionHasErrors('reason');

        $this->assertNull($record->fresh()->closed_by);
    }

    public function test_inactive_store_cannot_close_a_day(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->openRecord('2026-11-20');
        $this->store->update(['is_active' => false]);

        $this->closePast($coordinator, $record)->assertForbidden();
    }

    public function test_the_normal_close_stamps_the_time_and_is_not_late(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->openRecord('2026-11-26');

        $this->actingAs($coordinator)
            ->post(route('stores.daily-cash.close', $this->store), ['closing_cash' => '10.00', 'closing_bank' => '20.00'])
            ->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertSame($coordinator->id, $record->closed_by);
        $this->assertNotNull($record->closed_at);
        $this->assertFalse($record->closed_late);
    }

    public function test_unclosed_days_panel_is_shown_to_the_coordinator_only(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $this->openRecord('2026-11-20');

        $this->actingAs($coordinator)
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertSee('Earlier days not closed')
            ->assertSee('Friday, 20 Nov 2026')
            ->assertSee(route('stores.daily-cash.close-past', [$this->store, StoreDailyCashRecord::query()->sole()]), false);

        $this->actingAs($this->member(StoreStaff::ROLE_ASSISTANT))
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertDontSee('Earlier days not closed');
    }

    public function test_unclosed_days_panel_is_hidden_when_nothing_is_open_or_after_closing(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);

        $this->actingAs($coordinator)
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertDontSee('Earlier days not closed');

        $record = $this->openRecord('2026-11-20');
        $this->closePast($coordinator, $record)->assertSessionHasNoErrors();

        $this->actingAs($coordinator)
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertDontSee('Earlier days not closed');
    }

    public function test_todays_open_record_is_not_listed_as_an_earlier_day(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $this->openRecord('2026-11-26');

        $this->actingAs($coordinator)
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertDontSee('Earlier days not closed');
    }
}
