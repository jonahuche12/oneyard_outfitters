<?php

namespace Tests\Feature\Stock;

use App\Models\StockAudit;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class StockAuditPolicyTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = $this->makeStore('AUD01');
    }

    public function test_permission_is_seeded_for_admin_finance_and_auditor_only(): void
    {
        $this->seed(RbacSeeder::class);

        $slugs = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->join('roles', 'roles.id', '=', 'permission_role.role_id')
            ->where('permissions.slug', 'stock.audit')
            ->pluck('roles.slug')
            ->all();

        $this->assertEqualsCanonicalizing(['admin', 'finance', 'stock-auditor', 'super-admin'], $slugs);
    }

    public function test_auditor_can_view_and_record(): void
    {
        $user = $this->auditor();

        $this->assertTrue($this->can($user, 'view'));
        $this->assertTrue($this->can($user, 'record'));
    }

    public function test_store_staff_can_view_but_never_record(): void
    {
        $coordinator = $this->member($this->store, StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->member($this->store, StoreStaff::ROLE_ASSISTANT);

        foreach ([$coordinator, $assistant] as $user) {
            $this->assertTrue($this->can($user, 'view'));
            $this->assertFalse($this->can($user, 'record'));
        }
    }

    public function test_outsider_without_the_permission_is_denied(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->assertFalse($this->can($user, 'view'));
        $this->assertFalse($this->can($user, 'record'));
    }

    public function test_an_auditor_who_works_in_the_store_cannot_audit_it(): void
    {
        $user = $this->auditor();
        $this->member($this->store, StoreStaff::ROLE_ASSISTANT, $user);

        $this->assertTrue($this->can($user, 'view'));
        $this->assertFalse($this->can($user, 'record'));
    }

    public function test_an_auditor_who_works_elsewhere_can_audit_this_store(): void
    {
        $other = $this->makeStore('AUD02');
        $user = $this->auditor();
        $this->member($other, StoreStaff::ROLE_COORDINATOR, $user);

        $this->assertTrue($this->can($user, 'record'));
        $this->assertFalse($this->can($user, 'record', $other));
    }

    public function test_an_ended_assignment_no_longer_blocks_auditing(): void
    {
        $user = $this->auditor();

        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
        ]);

        $this->assertTrue($this->can($user, 'record'));
    }

    public function test_inactive_users_and_inactive_stores_are_denied(): void
    {
        $this->assertFalse($this->can($this->auditor(false), 'view'));
        $this->assertFalse($this->can($this->auditor(false), 'record'));

        $auditor = $this->auditor();
        $this->store->update(['is_active' => false]);

        $this->assertFalse($this->can($auditor, 'record'));
        $this->assertTrue($this->can($auditor, 'view'));
    }

    // ---------- helpers ----------

    private function makeStore(string $code): Store
    {
        return Store::query()->create(['name' => 'Store '.$code, 'code' => $code, 'is_active' => true]);
    }

    private function auditor(bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);

        $permissionId = DB::table('permissions')->where('slug', 'stock.audit')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'name' => 'Record stock audits',
                'slug' => 'stock.audit',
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

    private function member(Store $store, string $role, ?User $user = null): User
    {
        $user ??= User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subDay(),
        ]);

        return $user;
    }

    private function can(User $user, string $ability, ?Store $store = null): bool
    {
        return Gate::forUser($user)->allows($ability, [StockAudit::class, $store ?? $this->store]);
    }
}
