<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\SyncArbitragePartnerRole;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitragePartnerRoleSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    private function userWithRoles(string ...$slugs): User
    {
        $user = User::factory()->create(['is_active' => true]);

        foreach ($slugs as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        return $user->fresh();
    }

    private function sync(User $actor, User $target, array $slugs): void
    {
        $ids = Role::query()->whereIn('slug', $slugs)->pluck('id')->all();

        (new SyncArbitragePartnerRole())->execute($actor, $target, $ids);
    }

    private function roleSlugs(User $user): array
    {
        return $user->fresh()->roles->pluck('slug')->sort()->values()->all();
    }

    private function profile(User $user): ?ArbitragePartner
    {
        return ArbitragePartner::query()->where('user_id', $user->id)->first();
    }

    private function principal(User $user, string $amount, string $effectiveAfter = '2026-12-01'): void
    {
        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => $amount,
            'effective_after' => $effectiveAfter,
        ]);
    }

    public function test_assigning_the_role_creates_an_active_profile(): void
    {
        $admin = $this->userWithRoles('admin');
        $target = $this->userWithRoles('sales');

        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);

        $this->assertSame(['arbitrage-partner', 'sales'], $this->roleSlugs($target));

        $profile = $this->profile($target);
        $this->assertNotNull($profile);
        $this->assertSame(ArbitragePartner::STATUS_ACTIVE, $profile->status);
        $this->assertSame($admin->id, $profile->created_by);
        $this->assertNull($profile->terms_accepted_at);
    }

    public function test_assigning_again_does_not_duplicate_the_profile(): void
    {
        $admin = $this->userWithRoles('admin');
        $target = $this->userWithRoles('sales');

        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);
        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);

        $this->assertSame(1, ArbitragePartner::query()->where('user_id', $target->id)->count());
    }

    public function test_removing_the_role_with_nothing_owed_closes_the_profile_and_keeps_the_row(): void
    {
        $admin = $this->userWithRoles('admin');
        $target = $this->userWithRoles('sales');

        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);
        $this->sync($admin, $target, ['sales']);

        $this->assertSame(['sales'], $this->roleSlugs($target));
        $this->assertSame(ArbitragePartner::STATUS_CLOSED, $this->profile($target)->status);
    }

    public function test_assigning_the_role_again_reopens_a_closed_profile(): void
    {
        $admin = $this->userWithRoles('admin');
        $target = $this->userWithRoles('sales');

        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);
        $this->sync($admin, $target, ['sales']);
        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);

        $this->assertSame(1, ArbitragePartner::query()->where('user_id', $target->id)->count());
        $this->assertSame(ArbitragePartner::STATUS_ACTIVE, $this->profile($target)->status);
    }

    public function test_removal_is_blocked_while_principal_remains(): void
    {
        $admin = $this->userWithRoles('admin');
        $target = $this->userWithRoles('sales');
        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);
        $this->principal($target, '5000.00');

        try {
            $this->sync($admin, $target, ['sales']);
            $this->fail('Removal should have been blocked.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('roles', $e->errors());
        }

        $this->assertContains('arbitrage-partner', $this->roleSlugs($target));
        $this->assertSame(ArbitragePartner::STATUS_ACTIVE, $this->profile($target)->status);
    }

    public function test_future_dated_principal_still_blocks_removal(): void
    {
        $admin = $this->userWithRoles('admin');
        $target = $this->userWithRoles('sales');
        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);
        $this->principal($target, '200.00', '2099-01-01');

        $this->expectException(ValidationException::class);
        $this->sync($admin, $target, ['sales']);
    }

    public function test_removal_is_blocked_while_a_deposit_is_pending(): void
    {
        $admin = $this->userWithRoles('admin');
        $target = $this->userWithRoles('sales');
        $this->sync($admin, $target, ['sales', 'arbitrage-partner']);

        ArbitrageDeposit::query()->create([
            'user_id' => $target->id,
            'amount' => '1000.00',
            'method' => ArbitrageDeposit::METHOD_BANK_TRANSFER,
            'status' => ArbitrageDeposit::STATUS_PENDING,
            'submitted_by' => $target->id,
        ]);

        try {
            $this->sync($admin, $target, ['sales']);
            $this->fail('Removal should have been blocked.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('roles', $e->errors());
        }

        $this->assertContains('arbitrage-partner', $this->roleSlugs($target));
    }

    public function test_nobody_changes_the_role_on_their_own_account(): void
    {
        $admin = $this->userWithRoles('admin');

        try {
            $this->sync($admin, $admin, ['admin', 'arbitrage-partner']);
            $this->fail('Self assignment should have been blocked.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('roles', $e->errors());
        }

        $this->assertSame(['admin'], $this->roleSlugs($admin));
        $this->assertNull($this->profile($admin));

        $partnerAdmin = $this->userWithRoles('admin', 'arbitrage-partner');

        $this->expectException(ValidationException::class);
        $this->sync($partnerAdmin, $partnerAdmin, ['admin']);
    }

    public function test_changing_the_role_needs_the_manage_permission(): void
    {
        $finance = $this->userWithRoles('finance');
        $target = $this->userWithRoles('sales');

        try {
            $this->sync($finance, $target, ['sales', 'arbitrage-partner']);
            $this->fail('Finance should not be able to enrol partners.');
        } catch (AuthorizationException) {
            $this->assertSame(['sales'], $this->roleSlugs($target));
            $this->assertNull($this->profile($target));
        }
    }

    public function test_other_role_changes_are_a_plain_sync_without_the_manage_permission(): void
    {
        $finance = $this->userWithRoles('finance');
        $target = $this->userWithRoles('sales');

        $this->sync($finance, $target, ['sales', 'delivery']);

        $this->assertSame(['delivery', 'sales'], $this->roleSlugs($target));
        $this->assertNull($this->profile($target));
    }

    public function test_creating_a_staff_account_with_the_role_creates_the_profile(): void
    {
        Mail::fake();
        Queue::fake();

        $super = $this->userWithRoles('super-admin');
        $partnerRole = Role::query()->where('slug', 'arbitrage-partner')->firstOrFail();

        $this->actingAs($super)
            ->post(route('staff.store'), [
                'name' => 'Ada Partner',
                'email' => 'ada.partner@example.com',
                'phone' => '+2348012345678',
                'roles' => [$partnerRole->id],
            ])
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'ada.partner@example.com')->firstOrFail();

        $this->assertSame(['arbitrage-partner'], $this->roleSlugs($created));
        $this->assertSame(
            ArbitragePartner::STATUS_ACTIVE,
            ArbitragePartner::query()->where('user_id', $created->id)->value('status')
        );
    }
}
