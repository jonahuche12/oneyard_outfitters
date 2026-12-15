<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Actions\Rewards\ResendRewardLink;
use App\Actions\Rewards\SetRewardsEnabled;
use App\Jobs\SendSaleRewardEmail;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\Permission;
use App\Models\RewardSetting;
use App\Models\RewardSettingAudit;
use App\Models\Role;
use App\Models\User;
use App\Support\Rewards\RewardsFeature;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardsSwitchBackendTest extends TestCase
{
    use BuildsRewardWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers')->assertSuccessful();
        config(['services.whatsapp.enabled' => false]);
    }

    private function saveSwitch(string $value): void
    {
        RewardSetting::query()->updateOrCreate(['name' => RewardsFeature::SETTING], ['value' => $value]);
    }

    private function superAdmin(bool $active = true): User
    {
        $role = Role::query()->firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'description' => 'Test']);
        $user = User::factory()->create(['is_active' => $active]);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    private function manager(): User
    {
        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'rewards.manage'],
            ['name' => 'Manage Rewards', 'description' => 'Test']
        );
        $role = Role::query()->create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'description' => 'Test']);
        $role->permissions()->attach($permission->id);
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    /** @return array{0: CustomerReward, 1: string} */
    private function pendingReward(): array
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store, ['email' => 'ada@example.com']);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardEmail::class)->first()->token;

        return [$reward->fresh(), $token];
    }

    public function test_the_claim_page_is_unavailable_while_off_and_the_link_survives(): void
    {
        [$reward, $token] = $this->pendingReward();
        $this->saveSwitch('0');

        $this->get(route('rewards.claim.show', $token))->assertStatus(503)->assertSee('temporarily unavailable');
        $this->post(route('rewards.claim.store', $token), ['network' => 'mtn', 'product_type' => 'airtime'])->assertStatus(503);

        $fresh = $reward->fresh();
        $this->assertSame(CustomerReward::STATUS_PENDING, $fresh->status);
        $this->assertSame(hash('sha256', $token), $fresh->claim_token_hash);
        $this->assertSame(0, CustomerRewardEvent::query()->where('customer_reward_id', $reward->id)->where('event_type', 'claimed')->count());

        $this->saveSwitch('1');
        $this->get(route('rewards.claim.show', $token))->assertOk();
    }

    public function test_resending_a_link_is_refused_while_off(): void
    {
        [$reward] = $this->pendingReward();
        $manager = $this->manager();
        $this->saveSwitch('0');

        try {
            app(ResendRewardLink::class)->execute($manager, $reward->id, 'Customer lost the message', ['email']);
            $this->fail('Expected the resend to be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reward', $e->errors());
        }

        $this->assertSame(0, CustomerRewardEvent::query()->where('customer_reward_id', $reward->id)->where('event_type', 'link_resent')->count());
    }

    public function test_a_super_admin_switches_rewards_off_and_on_and_it_is_audited(): void
    {
        config(['rewards.enabled' => true]);
        $admin = $this->superAdmin();

        app(SetRewardsEnabled::class)->execute($admin, false, 'Pausing while the vendor is down');

        $this->assertFalse(RewardsFeature::enabled());
        $audit = RewardSettingAudit::query()->latest('id')->first();
        $this->assertSame('1', $audit->old_value);
        $this->assertSame('0', $audit->new_value);
        $this->assertSame($admin->id, (int) $audit->actor_id);
        $this->assertSame('Pausing while the vendor is down', $audit->reason);

        app(SetRewardsEnabled::class)->execute($admin, true, 'Vendor is back, resuming rewards');

        $this->assertTrue(RewardsFeature::enabled());
        $this->assertSame(2, RewardSettingAudit::query()->count());
    }

    public function test_only_an_active_super_admin_may_switch_and_a_short_reason_or_no_change_is_refused(): void
    {
        config(['rewards.enabled' => true]);
        $action = app(SetRewardsEnabled::class);

        foreach ([$this->manager(), $this->superAdmin(false)] as $user) {
            try {
                $action->execute($user, false, 'Pausing while the vendor is down');
                $this->fail('Expected an authorization failure.');
            } catch (AuthorizationException) {
                $this->assertTrue(RewardsFeature::enabled());
            }
        }

        $admin = $this->superAdmin();

        try {
            $action->execute($admin, false, 'short');
            $this->fail('Expected a validation failure.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reason', $e->errors());
        }

        try {
            $action->execute($admin, true, 'Already on, no change here');
            $this->fail('Expected a no-change refusal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('enabled', $e->errors());
        }

        $this->assertSame(0, RewardSettingAudit::query()->count());
        $this->assertSame(0, RewardSetting::query()->count());
    }

    public function test_the_switch_route_is_for_super_admins_only(): void
    {
        config(['rewards.enabled' => true]);
        $payload = ['enabled' => '0', 'switch_reason' => 'Pausing while the vendor is down'];

        $this->actingAs($this->manager())->post(route('rewards.manage.switch'), $payload)->assertForbidden();
        $this->assertTrue(RewardsFeature::enabled());

        $this->actingAs($this->superAdmin())->post(route('rewards.manage.switch'), $payload)
            ->assertRedirect(route('rewards.manage.index'));
        $this->assertFalse(RewardsFeature::enabled());
    }

    public function test_the_switch_route_refuses_a_short_reason_and_a_bad_value(): void
    {
        config(['rewards.enabled' => true]);
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post(route('rewards.manage.switch'), ['enabled' => '0', 'switch_reason' => 'short'])
            ->assertSessionHasErrors('switch_reason');
        $this->actingAs($admin)->post(route('rewards.manage.switch'), ['enabled' => 'maybe', 'switch_reason' => 'Pausing while the vendor is down'])
            ->assertStatus(422);

        $this->assertTrue(RewardsFeature::enabled());
    }
}
