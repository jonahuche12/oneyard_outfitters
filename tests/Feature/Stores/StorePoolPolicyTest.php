<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StorePool;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class StorePoolPolicyTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Store::query()->create(['name' => 'Policy Store', 'code' => 'POL01', 'is_active' => true]);
    }

    private function finalizer(bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);

        $permissionId = DB::table('permissions')->where('slug', 'stores.pools.finalize')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'name' => 'Finalize store pools',
                'slug' => 'stores.pools.finalize',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Role '.str()->random(6),
            'slug' => 'role-'.strtolower(str()->random(8)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $user->id]);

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

    private function can(User $user, string $ability): bool
    {
        return Gate::forUser($user)->allows($ability, [StorePool::class, $this->store]);
    }

    public function test_finalizer_can_view_and_finalize(): void
    {
        $user = $this->finalizer();

        $this->assertTrue($this->can($user, 'view'));
        $this->assertTrue($this->can($user, 'finalize'));
    }

    public function test_coordinator_can_view_but_not_finalize(): void
    {
        $user = $this->member(StoreStaff::ROLE_COORDINATOR);

        $this->assertTrue($this->can($user, 'view'));
        $this->assertFalse($this->can($user, 'finalize'));
    }

    public function test_assistant_and_outsider_are_denied(): void
    {
        $this->assertFalse($this->can($this->member(StoreStaff::ROLE_ASSISTANT), 'view'));
        $this->assertFalse($this->can(User::factory()->create(['is_active' => true]), 'view'));
    }

    public function test_coordinator_of_another_store_is_denied(): void
    {
        $other = Store::query()->create(['name' => 'Other', 'code' => 'OTH01', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $other->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now()->subDay(),
        ]);

        $this->assertFalse($this->can($user, 'view'));
    }

    public function test_inactive_users_and_inactive_stores_are_denied(): void
    {
        $this->assertFalse($this->can($this->finalizer(false), 'view'));

        $this->store->update(['is_active' => false]);
        $this->assertFalse($this->can($this->finalizer(), 'finalize'));
    }
}
