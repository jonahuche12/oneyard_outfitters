<?php

namespace Tests\Feature\Stores;

use App\Models\Role;
use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreReopenDayUiTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-06 12:00:00');
        config(['stores.timezone' => 'Africa/Lagos']);

        $this->store = Store::query()->create(['name' => 'Ui Store', 'code' => 'UIR01', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => '2026-12-01 00:00:00',
        ]);

        return $user;
    }

    private function day(bool $closed): StoreDailyCashRecord
    {
        $opener = User::factory()->create(['is_active' => true]);

        return StoreDailyCashRecord::query()->create(array_filter([
            'store_id' => $this->store->id,
            'business_date' => '2026-12-06',
            'opening_cash' => '1000.00',
            'opening_bank' => '500.00',
            'opened_by' => $opener->id,
            'closing_cash' => $closed ? '900.00' : null,
            'closing_bank' => $closed ? '700.00' : null,
            'closed_by' => $closed ? $opener->id : null,
            'closed_at' => $closed ? now() : null,
        ], fn ($v) => $v !== null));
    }

    public function test_coordinator_sees_the_reopen_control_on_a_closed_day(): void
    {
        $record = $this->day(true);

        $this->actingAs($this->member(StoreStaff::ROLE_COORDINATOR))
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertSee('Reopen business day')
            ->assertSee(route('stores.daily-cash.reopen', [$this->store, $record]), false);
    }

    public function test_the_control_is_hidden_while_the_day_is_open(): void
    {
        $this->day(false);

        $this->actingAs($this->member(StoreStaff::ROLE_COORDINATOR))
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertDontSee('Reopen business day');
    }

    public function test_assistants_do_not_see_the_control(): void
    {
        $this->day(true);

        $this->actingAs($this->member(StoreStaff::ROLE_ASSISTANT))
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertDontSee('Reopen business day');
    }

    public function test_an_admin_who_is_not_store_staff_sees_the_control(): void
    {
        $this->seed(RbacSeeder::class);
        $record = $this->day(true);

        $admin = User::factory()->create(['is_active' => true]);
        $admin->roles()->attach(Role::query()->where('slug', 'admin')->firstOrFail()->id);

        $this->actingAs($admin)
            ->get(route('stores.show', $this->store))
            ->assertOk()
            ->assertSee('Reopen business day')
            ->assertSee(route('stores.daily-cash.reopen', [$this->store, $record]), false);
    }
}
