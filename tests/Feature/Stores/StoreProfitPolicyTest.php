<?php

namespace Tests\Feature\Stores;

use App\Models\Role;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreProfitPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(?string $slug, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['is_active' => true], $attrs));

        if ($slug) {
            $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    private function store(): Store
    {
        return Store::query()->create(['name' => 'Profit Store', 'code' => 'PRF01', 'is_active' => true]);
    }

    public function test_only_admins_and_super_admins_may_view_profit(): void
    {
        $store = $this->store();

        $this->assertTrue($this->userWithRole('admin')->can('viewProfit', $store));
        $this->assertTrue($this->userWithRole('super-admin')->can('viewProfit', $store));
        $this->assertFalse($this->userWithRole('finance')->can('viewProfit', $store));
        $this->assertFalse($this->userWithRole(null)->can('viewProfit', $store));
    }

    public function test_a_store_coordinator_cannot_unless_also_an_admin(): void
    {
        $store = $this->store();

        $coordinator = $this->userWithRole(null);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $coordinator->id,
            'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now()->subDay(),
        ]);
        $this->assertFalse($coordinator->can('viewProfit', $store));

        // A store allows one active coordinator, so the admin coordinates a second store.
        $second = Store::query()->create(['name' => 'Second Profit', 'code' => 'PRF02', 'is_active' => true]);
        $adminCoordinator = $this->userWithRole('admin');
        StoreStaff::query()->create([
            'store_id' => $second->id, 'user_id' => $adminCoordinator->id,
            'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now()->subDay(),
        ]);
        $this->assertTrue($adminCoordinator->can('viewProfit', $second));
    }

    public function test_an_inactive_admin_is_refused(): void
    {
        $this->assertFalse($this->userWithRole('admin', ['is_active' => false])->can('viewProfit', $this->store()));
    }
}
