<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ArbitragePolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    private function userWithRole(string ...$slugs): User
    {
        $user = User::factory()->create(['is_active' => true]);

        foreach ($slugs as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        return $user->fresh();
    }

    private function allows(User $user, string $ability, mixed $arguments = []): bool
    {
        return Gate::forUser($user)->allows($ability, $arguments);
    }

    private function deposit(User $owner, User $submitter, string $status = 'pending'): ArbitrageDeposit
    {
        return ArbitrageDeposit::query()->create([
            'user_id' => $owner->id,
            'amount' => '1000.00',
            'method' => ArbitrageDeposit::METHOD_BANK_TRANSFER,
            'status' => $status,
            'submitted_by' => $submitter->id,
        ]);
    }

    private function profile(User $user): ArbitragePartner
    {
        return ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
        ]);
    }

    private function slugs(string $role): array
    {
        return Role::query()->where('slug', $role)->firstOrFail()
            ->permissions()->pluck('slug')->sort()->values()->all();
    }

    public function test_seeded_roles_carry_the_expected_arbitrage_permissions(): void
    {
        $this->assertSame(['arbitrage.partner'], $this->slugs('arbitrage-partner'));

        $finance = $this->slugs('finance');
        foreach (['arbitrage.deposits.confirm', 'arbitrage.pools.finalize', 'arbitrage.view'] as $slug) {
            $this->assertContains($slug, $finance);
        }
        $this->assertNotContains('arbitrage.partner', $finance);
        $this->assertNotContains('arbitrage.partners.manage', $finance);

        $admin = $this->slugs('admin');
        foreach (['arbitrage.partners.manage', 'arbitrage.view'] as $slug) {
            $this->assertContains($slug, $admin);
        }
        $this->assertNotContains('arbitrage.deposits.confirm', $admin);
        $this->assertNotContains('arbitrage.pools.finalize', $admin);

        $super = $this->slugs('super-admin');
        foreach ([
            'arbitrage.partner', 'arbitrage.deposits.confirm', 'arbitrage.pools.finalize',
            'arbitrage.partners.manage', 'arbitrage.view',
        ] as $slug) {
            $this->assertContains($slug, $super);
        }
    }

    public function test_partner_area_is_for_active_partner_accounts_only(): void
    {
        $partner = $this->userWithRole('arbitrage-partner');
        $finance = $this->userWithRole('finance');

        $this->assertTrue($this->allows($partner, 'area', ArbitragePartner::class));
        $this->assertFalse($this->allows($finance, 'area', ArbitragePartner::class));

        $partner->update(['is_active' => false]);
        $this->assertFalse($this->allows($partner->fresh(), 'area', ArbitragePartner::class));
    }

    public function test_a_partner_sees_only_their_own_profile_and_deposits(): void
    {
        $partner = $this->userWithRole('arbitrage-partner');
        $other = $this->userWithRole('arbitrage-partner');
        $finance = $this->userWithRole('finance');

        $own = $this->profile($partner);
        $theirs = $this->profile($other);

        $this->assertTrue($this->allows($partner, 'view', $own));
        $this->assertFalse($this->allows($partner, 'view', $theirs));
        $this->assertTrue($this->allows($finance, 'view', $theirs));
        $this->assertFalse($this->allows($partner, 'viewAny', ArbitragePartner::class));
        $this->assertTrue($this->allows($finance, 'viewAny', ArbitragePartner::class));

        $mine = $this->deposit($partner, $partner);
        $notMine = $this->deposit($other, $other);

        $this->assertTrue($this->allows($partner, 'view', $mine));
        $this->assertFalse($this->allows($partner, 'view', $notMine));
        $this->assertTrue($this->allows($finance, 'view', $notMine));
    }

    public function test_managers_enrol_partners_but_never_manage_their_own_profile(): void
    {
        $admin = $this->userWithRole('admin', 'arbitrage-partner');
        $partner = $this->userWithRole('arbitrage-partner');
        $finance = $this->userWithRole('finance');

        $this->assertTrue($this->allows($admin, 'create', ArbitragePartner::class));
        $this->assertFalse($this->allows($partner, 'create', ArbitragePartner::class));
        $this->assertFalse($this->allows($finance, 'create', ArbitragePartner::class));

        $this->assertTrue($this->allows($admin, 'update', $this->profile($partner)));
        $this->assertFalse($this->allows($admin, 'update', $this->profile($admin)));
    }

    public function test_deposits_can_be_declared_by_the_partner_or_by_a_manager_for_someone_else(): void
    {
        $partner = $this->userWithRole('arbitrage-partner');
        $admin = $this->userWithRole('admin', 'arbitrage-partner');
        $finance = $this->userWithRole('finance');

        $this->assertTrue($this->allows($partner, 'submitOwn', ArbitrageDeposit::class));
        $this->assertFalse($this->allows($finance, 'submitOwn', ArbitrageDeposit::class));

        $this->assertTrue($this->allows($admin, 'submitFor', [ArbitrageDeposit::class, $partner]));
        $this->assertFalse($this->allows($admin, 'submitFor', [ArbitrageDeposit::class, $admin]));
        $this->assertFalse($this->allows($finance, 'submitFor', [ArbitrageDeposit::class, $partner]));
    }

    public function test_finance_reviews_pending_deposits_of_other_people_only(): void
    {
        $partner = $this->userWithRole('arbitrage-partner');
        $finance = $this->userWithRole('finance');
        $admin = $this->userWithRole('admin');
        $super = $this->userWithRole('super-admin');

        $deposit = $this->deposit($partner, $partner);

        foreach (['confirm', 'reject'] as $ability) {
            $this->assertTrue($this->allows($finance, $ability, $deposit));
            $this->assertTrue($this->allows($super, $ability, $deposit));
            $this->assertFalse($this->allows($admin, $ability, $deposit));
            $this->assertFalse($this->allows($partner, $ability, $deposit));
        }
    }

    public function test_nobody_reviews_a_deposit_they_submitted_or_that_is_their_own(): void
    {
        $partner = $this->userWithRole('arbitrage-partner');
        $finance = $this->userWithRole('finance');
        $financePartner = $this->userWithRole('finance', 'arbitrage-partner');

        // Recorded by finance on the partner's behalf: that finance user cannot confirm it.
        $recorded = $this->deposit($partner, $finance);
        $this->assertFalse($this->allows($finance, 'confirm', $recorded));

        // A finance user who is also a partner cannot review their own deposit.
        $own = $this->deposit($financePartner, $financePartner);
        $this->assertFalse($this->allows($financePartner, 'confirm', $own));
        $this->assertFalse($this->allows($financePartner, 'reject', $own));
    }

    public function test_only_pending_deposits_can_be_reviewed(): void
    {
        $partner = $this->userWithRole('arbitrage-partner');
        $finance = $this->userWithRole('finance');

        foreach (['confirmed', 'rejected'] as $status) {
            $deposit = $this->deposit($partner, $partner, $status);

            $this->assertFalse($this->allows($finance, 'confirm', $deposit));
            $this->assertFalse($this->allows($finance, 'reject', $deposit));
        }
    }

    public function test_finalizing_pools_needs_the_permission_and_an_active_account(): void
    {
        $finance = $this->userWithRole('finance');
        $admin = $this->userWithRole('admin');
        $partner = $this->userWithRole('arbitrage-partner');
        $super = $this->userWithRole('super-admin');

        $this->assertTrue($this->allows($finance, 'finalize', ArbitragePool::class));
        $this->assertTrue($this->allows($super, 'finalize', ArbitragePool::class));
        $this->assertFalse($this->allows($admin, 'finalize', ArbitragePool::class));
        $this->assertFalse($this->allows($partner, 'finalize', ArbitragePool::class));

        $this->assertTrue($this->allows($finance, 'viewAny', ArbitragePool::class));
        $this->assertFalse($this->allows($partner, 'viewAny', ArbitragePool::class));

        $finance->update(['is_active' => false]);
        $this->assertFalse($this->allows($finance->fresh(), 'finalize', ArbitragePool::class));
    }
}
