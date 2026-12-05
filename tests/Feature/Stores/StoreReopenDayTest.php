<?php

namespace Tests\Feature\Stores;

use App\Models\Role;
use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyCashReopen;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreReopenDayTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-06 12:00:00');
        config(['stores.timezone' => 'Africa/Lagos']);

        $this->store = Store::query()->create(['name' => 'Reopen Store', 'code' => 'REO01', 'is_active' => true]);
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
            'starts_at' => '2026-12-01 00:00:00',
        ]);

        return $user;
    }

    private function withRole(string $slug, array $userAttributes = []): User
    {
        $user = User::factory()->create(array_merge(['is_active' => true], $userAttributes));
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function closedRecord(string $date = '2026-12-06', ?Store $store = null): StoreDailyCashRecord
    {
        $opener = User::factory()->create(['is_active' => true]);

        return StoreDailyCashRecord::query()->create([
            'store_id' => ($store ?? $this->store)->id,
            'business_date' => $date,
            'opening_cash' => '1000.00',
            'opening_bank' => '500.00',
            'opened_by' => $opener->id,
            'closing_cash' => '900.00',
            'closing_bank' => '700.00',
            'closed_by' => $opener->id,
            'closed_at' => now(),
        ]);
    }

    private function reopen(User $user, StoreDailyCashRecord $record, array $data = [], ?Store $store = null)
    {
        return $this->actingAs($user)->post(
            route('stores.daily-cash.reopen', [$store ?? $this->store, $record]),
            array_merge(['reason' => 'Counted wrongly; need to correct the figures.'], $data)
        );
    }

    public function test_coordinator_reopens_todays_closed_day_and_it_is_audited(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->closedRecord();

        $this->reopen($coordinator, $record)
            ->assertRedirect(route('stores.show', $this->store))
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertNull($record->closed_by);
        $this->assertNull($record->closing_cash);
        $this->assertNull($record->closing_bank);
        $this->assertNull($record->closed_at);
        $this->assertFalse($record->closed_late);

        $audit = StoreDailyCashReopen::query()->sole();
        $this->assertSame($coordinator->id, $audit->reopened_by);
        $this->assertSame('900.00', $audit->previous_closing_cash);
        $this->assertSame('700.00', $audit->previous_closing_bank);
        $this->assertSame('Counted wrongly; need to correct the figures.', $audit->reason);
    }

    public function test_admin_and_super_admin_can_reopen(): void
    {
        $record = $this->closedRecord();
        $this->reopen($this->withRole('admin'), $record)->assertSessionHasNoErrors();
        $this->assertNull($record->fresh()->closed_by);

        $other = Store::query()->create(['name' => 'Second', 'code' => 'REO02', 'is_active' => true]);
        $second = $this->closedRecord('2026-12-06', $other);
        $this->reopen($this->withRole('super-admin'), $second, [], $other)->assertSessionHasNoErrors();
        $this->assertNull($second->fresh()->closed_by);
    }

    public function test_assistants_outsiders_and_inactive_users_are_refused(): void
    {
        $record = $this->closedRecord();

        $this->reopen($this->member(StoreStaff::ROLE_ASSISTANT), $record)->assertForbidden();
        $this->reopen(User::factory()->create(['is_active' => true]), $record)->assertForbidden();

        $other = Store::query()->create(['name' => 'Other', 'code' => 'REO03', 'is_active' => true]);
        $this->reopen($this->member(StoreStaff::ROLE_COORDINATOR, $other), $record)->assertForbidden();

        $inactiveAdmin = $this->withRole('admin', ['is_active' => false]);
        $this->actingAs($inactiveAdmin)
            ->post(route('stores.daily-cash.reopen', [$this->store, $record]), ['reason' => 'Counted wrongly; need to correct.'])
            ->assertRedirect();

        $this->assertNotNull($record->fresh()->closed_by);
        $this->assertSame(0, StoreDailyCashReopen::query()->count());
    }

    public function test_inactive_store_cannot_be_reopened(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->closedRecord();
        $this->store->update(['is_active' => false]);

        $this->reopen($coordinator, $record)->assertForbidden();
    }

    public function test_an_earlier_day_cannot_be_reopened(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->closedRecord('2026-12-05');

        $this->reopen($coordinator, $record)->assertSessionHasErrors('reopen');
        $this->assertNotNull($record->fresh()->closed_by);
    }

    public function test_the_lagos_day_decides_whether_it_is_still_today(): void
    {
        // 23:30 UTC on 6 Dec is 00:30 on 7 Dec in Lagos, so 6 Dec is now an earlier day.
        Carbon::setTestNow('2026-12-06 23:30:00');

        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->closedRecord('2026-12-06');

        $this->reopen($coordinator, $record)->assertSessionHasErrors('reopen');
        $this->assertNotNull($record->fresh()->closed_by);
    }

    public function test_an_open_day_cannot_be_reopened(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->closedRecord();
        $record->update(['closing_cash' => null, 'closing_bank' => null, 'closed_by' => null, 'closed_at' => null]);

        $this->reopen($coordinator, $record)->assertSessionHasErrors('reopen');
        $this->assertSame(0, StoreDailyCashReopen::query()->count());
    }

    public function test_reason_is_required_and_must_be_long_enough(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->closedRecord();

        $this->reopen($coordinator, $record, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->reopen($coordinator, $record, ['reason' => 'too short'])->assertSessionHasErrors('reason');
        $this->reopen($coordinator, $record, ['reason' => str_repeat('x', 501)])->assertSessionHasErrors('reason');

        $this->assertNotNull($record->fresh()->closed_by);
    }

    public function test_a_record_from_another_store_is_not_found(): void
    {
        $other = Store::query()->create(['name' => 'Foreign', 'code' => 'REO04', 'is_active' => true]);
        $foreign = $this->closedRecord('2026-12-06', $other);

        $this->reopen($this->member(StoreStaff::ROLE_COORDINATOR), $foreign)->assertNotFound();
    }

    public function test_a_reopened_day_can_be_closed_again_normally(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $record = $this->closedRecord();

        $this->reopen($coordinator, $record)->assertSessionHasNoErrors();

        $this->actingAs($coordinator)
            ->post(route('stores.daily-cash.close', $this->store), ['closing_cash' => '910.00', 'closing_bank' => '710.00'])
            ->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertSame($coordinator->id, $record->closed_by);
        $this->assertSame('910.00', $record->closing_cash);
        $this->assertFalse($record->closed_late);
    }

    public function test_reopen_records_are_append_only(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);
        $this->reopen($coordinator, $this->closedRecord());

        $audit = StoreDailyCashReopen::query()->sole();

        $this->expectException(\LogicException::class);
        $audit->update(['reason' => 'Changed after the fact.']);
    }
}
