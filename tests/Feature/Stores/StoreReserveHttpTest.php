<?php

namespace Tests\Feature\Stores;

use App\Models\Role;
use App\Models\Store;
use App\Models\StoreReserveEntry;
use App\Models\StoreStaff;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreReserveHttpTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->store = $this->makeStore();
        $this->credit($this->store, '500.00');
    }

    private function makeStore(bool $active = true): Store
    {
        return Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => $active,
        ]);
    }

    private function credit(Store $store, string $amount): void
    {
        StoreReserveEntry::query()->create([
            'store_id' => $store->id,
            'type' => StoreReserveEntry::TYPE_POOL_RESERVE,
            'amount' => $amount,
        ]);
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail()->id);

        return $user;
    }

    private function member(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subDay(),
        ]);

        return $user;
    }

    public function test_finance_can_spend_through_http(): void
    {
        $this->actingAs($this->userWithRole('finance'))
            ->post(route('stores.pool.reserve.spend', $this->store), [
                'amount' => '120.00', 'reason' => 'Rent for the shop',
            ])
            ->assertRedirect(route('stores.pool.show', $this->store))
            ->assertSessionHas('status');

        $this->assertSame('380.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_overdraft_through_http_redirects_back_with_an_error(): void
    {
        $this->actingAs($this->userWithRole('finance'))
            ->from(route('stores.pool.show', $this->store))
            ->post(route('stores.pool.reserve.spend', $this->store), [
                'amount' => '900.00', 'reason' => 'Rent for the shop',
            ])
            ->assertRedirect(route('stores.pool.show', $this->store))
            ->assertSessionHasErrors('amount');

        $this->assertSame('500.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_outsider_and_coordinator_cannot_spend(): void
    {
        $payload = ['amount' => '10.00', 'reason' => 'Rent for the shop'];

        $this->actingAs($this->userWithRole('sales'))
            ->post(route('stores.pool.reserve.spend', $this->store), $payload)
            ->assertForbidden();

        $this->actingAs($this->member(StoreStaff::ROLE_COORDINATOR))
            ->post(route('stores.pool.reserve.spend', $this->store), $payload)
            ->assertForbidden();

        $this->assertSame('500.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_inactive_store_refuses_spend_through_policy(): void
    {
        $store = $this->makeStore(false);
        $this->credit($store, '100.00');

        $this->actingAs($this->userWithRole('finance'))
            ->post(route('stores.pool.reserve.spend', $store), [
                'amount' => '10.00', 'reason' => 'Rent for the shop',
            ])
            ->assertForbidden();
    }

    public function test_finance_user_working_in_the_store_cannot_spend(): void
    {
        $actor = $this->userWithRole('finance');
        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $actor->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now()->subDay(),
        ]);

        $this->actingAs($actor)
            ->post(route('stores.pool.reserve.spend', $this->store), [
                'amount' => '10.00', 'reason' => 'Rent for the shop',
            ])
            ->assertForbidden();
    }

    public function test_reversal_through_http_restores_the_balance(): void
    {
        $actor = $this->userWithRole('finance');
        $spend = StoreReserveEntry::query()->create([
            'store_id' => $this->store->id,
            'type' => StoreReserveEntry::TYPE_SPEND,
            'amount' => '-100.00',
            'reason' => 'Rent for the shop',
        ]);

        $this->actingAs($actor)
            ->post(route('stores.pool.reserve.reverse', [$this->store, $spend]), ['reason' => 'Entered in error'])
            ->assertRedirect(route('stores.pool.show', $this->store));

        $this->assertSame('500.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_reversal_of_another_stores_entry_returns_404(): void
    {
        $other = $this->makeStore();
        $this->credit($other, '200.00');
        $spend = StoreReserveEntry::query()->create([
            'store_id' => $other->id,
            'type' => StoreReserveEntry::TYPE_SPEND,
            'amount' => '-50.00',
            'reason' => 'Rent for the shop',
        ]);

        $this->actingAs($this->userWithRole('finance'))
            ->post(route('stores.pool.reserve.reverse', [$this->store, $spend]), ['reason' => 'Entered in error'])
            ->assertNotFound();

        $this->assertSame('150.00', StoreReserveEntry::exactBalanceFor($other->id));
    }

    public function test_page_shows_balance_and_buttons_to_finance(): void
    {
        $this->actingAs($this->userWithRole('finance'))
            ->get(route('stores.pool.show', $this->store))
            ->assertOk()
            ->assertSee('Reserve')
            ->assertSee('500.00')
            ->assertSee('store-pool-spend-dialog');
    }

    public function test_coordinator_sees_balance_but_no_spend_controls(): void
    {
        $this->actingAs($this->member(StoreStaff::ROLE_COORDINATOR))
            ->get(route('stores.pool.show', $this->store))
            ->assertOk()
            ->assertSee('500.00')
            ->assertDontSee('store-pool-spend-dialog')
            ->assertDontSee('Record spend');
    }

    public function test_assistant_cannot_open_the_pool_page(): void
    {
        $this->actingAs($this->member(StoreStaff::ROLE_ASSISTANT))
            ->get(route('stores.pool.show', $this->store))
            ->assertForbidden();
    }
}
