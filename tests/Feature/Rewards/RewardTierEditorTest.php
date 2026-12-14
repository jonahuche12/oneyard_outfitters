<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Models\CustomerReward;
use App\Models\Permission;
use App\Models\RewardTier;
use App\Models\RewardTierAudit;
use App\Models\Role;
use App\Models\User;
use App\Support\Rewards\RewardTierResolver;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardTierEditorTest extends TestCase
{
    use BuildsRewardWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rewards.max_reward' => '500']);
        $this->artisan('rewards:seed-tiers')->assertSuccessful();
    }

    /**
     * @param  array<int, string>  $slugs
     */
    private function user(array $slugs): User
    {
        $role = Role::query()->create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'description' => 'Test']);

        foreach ($slugs as $slug) {
            $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'description' => 'Test']);
            $role->permissions()->attach($permission->id);
        }

        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function admin(): User
    {
        return $this->user(['rewards.view', 'rewards.settings']);
    }

    private function tier(string $min): RewardTier
    {
        return RewardTier::query()->where('min_amount', $min)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $over
     */
    private function edit(User $user, RewardTier $tier, array $over = [])
    {
        return $this->actingAs($user)->patch(route('rewards.tiers.update', $tier), array_merge([
            'reward_amount' => (string) (int) $tier->reward_amount,
            'is_active' => '1',
            'reason' => 'Adjusting the reward for a test',
        ], $over));
    }

    /**
     * @param  array<string, mixed>  $over
     */
    private function add(User $user, array $over = [])
    {
        return $this->actingAs($user)->post(route('rewards.tiers.store'), array_merge([
            'min_amount' => '60000',
            'reward_amount' => '500',
            'reason' => 'Adding a tier for a test',
        ], $over));
    }

    public function test_access_rules(): void
    {
        $this->get(route('rewards.tiers.index'))->assertRedirect();

        $this->actingAs($this->user([]))->get(route('rewards.tiers.index'))->assertForbidden();
        $this->actingAs($this->user(['rewards.view']))->get(route('rewards.tiers.index'))->assertOk();
        $this->actingAs($this->user(['rewards.settings']))->get(route('rewards.tiers.index'))->assertOk();
    }

    public function test_viewers_and_managers_cannot_change_tiers(): void
    {
        $tier = $this->tier('20000.00');

        foreach ([['rewards.view'], ['rewards.manage'], ['rewards.view', 'rewards.manage']] as $slugs) {
            $user = $this->user($slugs);

            $this->edit($user, $tier, ['reward_amount' => '350'])->assertForbidden();
            $this->add($user)->assertForbidden();
        }

        $this->assertSame('300.00', (string) $tier->fresh()->reward_amount);
        $this->assertSame(5, RewardTier::query()->count());
    }

    public function test_the_page_lists_the_tiers_the_cap_and_the_history(): void
    {
        $admin = $this->admin();
        $this->edit($admin, $this->tier('20000.00'), ['reward_amount' => '350', 'reason' => 'Trying a slightly higher reward']);

        $this->actingAs($admin)->get(route('rewards.tiers.index'))
            ->assertOk()
            ->assertSee('Reward tiers')
            ->assertSee('₦10,000')
            ->assertSee('₦500')
            ->assertSee('Trying a slightly higher reward')
            ->assertSee('data-tier-history', false);
    }

    public function test_editing_a_reward_writes_an_audit_row(): void
    {
        $admin = $this->admin();
        $tier = $this->tier('20000.00');
        $before = RewardTierAudit::query()->count();

        $this->edit($admin, $tier, ['reward_amount' => '350', 'reason' => 'Rewarding mid sized sales a little more'])
            ->assertRedirect(route('rewards.tiers.index'));

        $this->assertSame('350.00', (string) $tier->fresh()->reward_amount);
        $this->assertSame($before + 1, RewardTierAudit::query()->count());

        $audit = RewardTierAudit::query()->latest('id')->first();

        $this->assertSame('updated', $audit->action);
        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertSame('300.00', $audit->old_values['reward_amount']);
        $this->assertSame('350.00', $audit->new_values['reward_amount']);
        $this->assertSame('Rewarding mid sized sales a little more', $audit->reason);
    }

    public function test_a_reward_above_the_cap_is_refused(): void
    {
        $tier = $this->tier('50000.00');
        $before = RewardTierAudit::query()->count();

        $this->edit($this->admin(), $tier, ['reward_amount' => '600'])
            ->assertSessionHasErrors('reward_amount');

        $this->assertSame('500.00', (string) $tier->fresh()->reward_amount);
        $this->assertSame($before, RewardTierAudit::query()->count());
    }

    public function test_amounts_must_be_whole_and_above_zero(): void
    {
        $admin = $this->admin();
        $tier = $this->tier('20000.00');

        $this->edit($admin, $tier, ['reward_amount' => '250.5'])->assertSessionHasErrors('reward_amount');
        $this->edit($admin, $tier, ['reward_amount' => '0'])->assertSessionHasErrors('reward_amount');
        $this->edit($admin, $tier, ['reward_amount' => '-5'])->assertSessionHasErrors('reward_amount');
        $this->edit($admin, $tier, ['reward_amount' => 'abc'])->assertSessionHasErrors('reward_amount');

        $this->assertSame('300.00', (string) $tier->fresh()->reward_amount);
    }

    public function test_a_short_reason_is_refused_and_the_dialog_reopens(): void
    {
        $tier = $this->tier('20000.00');

        $this->edit($this->admin(), $tier, ['reward_amount' => '350', 'reason' => 'short'])
            ->assertSessionHasErrors('reason')
            ->assertSessionHas('reopen', 'tier-edit-'.$tier->id);

        $this->assertSame('300.00', (string) $tier->fresh()->reward_amount);
    }

    public function test_a_higher_tier_cannot_pay_less_than_a_lower_one(): void
    {
        $admin = $this->admin();

        // 10,000 would pay 450 while the 20,000 tier pays 300.
        $low = $this->tier('10000.00');
        $this->edit($admin, $low, ['reward_amount' => '450'])->assertSessionHasErrors('reward_amount');
        $this->assertSame('200.00', (string) $low->fresh()->reward_amount);

        // 50,000 would pay 100 while the 40,000 tier pays 400.
        $high = $this->tier('50000.00');
        $this->edit($admin, $high, ['reward_amount' => '100'])->assertSessionHasErrors('reward_amount');
        $this->assertSame('500.00', (string) $high->fresh()->reward_amount);
    }

    public function test_equal_rewards_are_allowed(): void
    {
        $low = $this->tier('10000.00');

        $this->edit($this->admin(), $low, ['reward_amount' => '300'])->assertSessionHasNoErrors();

        $this->assertSame('300.00', (string) $low->fresh()->reward_amount);
    }

    public function test_adding_a_tier(): void
    {
        $admin = $this->admin();

        $this->add($admin)->assertRedirect(route('rewards.tiers.index'));

        $tier = $this->tier('60000.00');
        $audit = RewardTierAudit::query()->latest('id')->first();

        $this->assertSame('500.00', (string) $tier->reward_amount);
        $this->assertTrue($tier->is_active);
        $this->assertSame($admin->id, $tier->created_by);
        $this->assertSame('created', $audit->action);
        $this->assertNull($audit->old_values);
        $this->assertSame('60000.00', $audit->new_values['min_amount']);

        $this->add($admin, ['min_amount' => '15000', 'reward_amount' => '250'])->assertSessionHasNoErrors();
        $this->assertSame(7, RewardTier::query()->count());
    }

    public function test_a_new_tier_must_respect_the_rules(): void
    {
        $admin = $this->admin();

        $this->add($admin, ['min_amount' => '500'])->assertSessionHasErrors('min_amount');
        $this->add($admin, ['min_amount' => '20000'])->assertSessionHasErrors('min_amount');
        $this->add($admin, ['min_amount' => '15000.5'])->assertSessionHasErrors('min_amount');
        $this->add($admin, ['reward_amount' => '600'])->assertSessionHasErrors('reward_amount');
        $this->add($admin, ['min_amount' => '70000', 'reward_amount' => '400'])->assertSessionHasErrors('reward_amount');
        $this->add($admin, ['reason' => 'short'])->assertSessionHasErrors('reason')->assertSessionHas('reopen', 'tier-add');

        $this->assertSame(5, RewardTier::query()->count());
    }

    public function test_the_lower_bound_cannot_be_changed(): void
    {
        $tier = $this->tier('20000.00');

        $this->edit($this->admin(), $tier, ['reward_amount' => '350', 'min_amount' => '99999'])
            ->assertSessionHasNoErrors();

        $this->assertSame('20000.00', (string) $tier->fresh()->min_amount);
        $this->assertSame('350.00', (string) $tier->fresh()->reward_amount);
    }

    public function test_switching_a_tier_off_is_audited_and_changes_the_next_reward(): void
    {
        $tier = $this->tier('50000.00');

        $this->edit($this->admin(), $tier, ['is_active' => '0'])->assertSessionHasNoErrors();

        $this->assertFalse($tier->fresh()->is_active);
        $this->assertSame('deactivated', RewardTierAudit::query()->latest('id')->first()->action);
        $this->assertSame('400.00', app(RewardTierResolver::class)->resolve('60000')['reward_amount']);
    }

    public function test_switching_off_the_last_active_tier_needs_confirmation(): void
    {
        $admin = $this->admin();

        RewardTier::query()->where('min_amount', '!=', '50000.00')->update(['is_active' => false]);
        $last = $this->tier('50000.00');

        $this->edit($admin, $last, ['is_active' => '0'])->assertSessionHasErrors('is_active');
        $this->assertTrue($last->fresh()->is_active);

        $this->edit($admin, $last, ['is_active' => '0', 'confirm_none' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse($last->fresh()->is_active);
        $this->assertNull(app(RewardTierResolver::class)->resolve('60000'));
    }

    public function test_a_change_that_changes_nothing_is_refused(): void
    {
        $before = RewardTierAudit::query()->count();

        $this->edit($this->admin(), $this->tier('20000.00'), ['reward_amount' => '300'])
            ->assertSessionHasErrors('tier');

        $this->assertSame($before, RewardTierAudit::query()->count());
    }

    public function test_editing_a_tier_never_changes_an_existing_reward(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '25000');

        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);

        $this->assertSame('300.00', (string) $reward->reward_amount);

        $tier = $this->tier('20000.00');
        $this->edit($this->admin(), $tier, ['reward_amount' => '350'])->assertSessionHasNoErrors();
        $this->edit($this->admin(), $tier, ['is_active' => '0'])->assertSessionHasNoErrors();

        $kept = CustomerReward::query()->find($reward->id);

        $this->assertSame('300.00', (string) $kept->reward_amount);
        $this->assertSame('20000.00', (string) $kept->tier_min_amount);
        $this->assertSame('pending', $kept->status);
    }

    public function test_the_preview_shows_the_reward_for_an_amount(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('rewards.tiers.index', ['try' => '25000']))
            ->assertOk()
            ->assertSee('data-try-result="300.00"', false);

        $this->actingAs($admin)->get(route('rewards.tiers.index', ['try' => '9000']))
            ->assertOk()
            ->assertSee('data-try-none', false);

        $this->actingAs($admin)->get(route('rewards.tiers.index', ['try' => 'abc']))
            ->assertOk()
            ->assertSee('data-try-none', false);
    }

    public function test_only_the_super_admin_holds_the_settings_permission_by_default(): void
    {
        $this->seed(RbacSeeder::class);

        $holds = fn (string $slug): bool => Role::query()
            ->where('slug', $slug)
            ->firstOrFail()
            ->permissions()
            ->where('slug', 'rewards.settings')
            ->exists();

        $this->assertTrue($holds('super-admin'));
        $this->assertFalse($holds('admin'));
        $this->assertFalse($holds('finance'));
    }
}
