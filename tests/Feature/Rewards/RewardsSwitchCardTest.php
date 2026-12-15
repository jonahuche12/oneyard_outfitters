<?php

namespace Tests\Feature\Rewards;

use App\Models\Permission;
use App\Models\RewardSetting;
use App\Models\Role;
use App\Models\User;
use App\Support\Rewards\RewardsFeature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardsSwitchCardTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<int, string>  $permissions */
    private function userWith(array $permissions, bool $superAdmin = false): User
    {
        $role = $superAdmin
            ? Role::query()->firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'description' => 'Test'])
            : Role::query()->create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'description' => 'Test']);

        foreach ($permissions as $slug) {
            $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => 'P '.$slug, 'description' => 'Test']);
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }

        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    private function saveSwitch(string $value): void
    {
        RewardSetting::query()->updateOrCreate(['name' => RewardsFeature::SETTING], ['value' => $value]);
    }

    public function test_viewers_see_the_state_but_never_the_button(): void
    {
        config(['rewards.enabled' => true]);
        $viewer = $this->userWith(['rewards.view']);

        $this->actingAs($viewer)->get(route('rewards.manage.index'))
            ->assertOk()
            ->assertSee('Rewards are ON')
            ->assertDontSee('data-switch-open', false);

        $this->saveSwitch('0');

        $this->actingAs($viewer)->get(route('rewards.manage.index'))
            ->assertOk()
            ->assertSee('Rewards are OFF')
            ->assertDontSee('data-switch-open', false);
    }

    public function test_a_manager_who_is_not_a_super_admin_gets_no_button(): void
    {
        config(['rewards.enabled' => true]);
        $manager = $this->userWith(['rewards.view', 'rewards.manage']);

        $this->actingAs($manager)->get(route('rewards.manage.index'))
            ->assertOk()
            ->assertDontSee('data-switch-open', false)
            ->assertDontSee('id="rewards-switch"', false);
    }

    public function test_a_super_admin_gets_the_button_and_a_dialog_that_matches_the_state(): void
    {
        config(['rewards.enabled' => true]);
        $admin = $this->userWith(['rewards.view', 'rewards.manage'], true);

        $this->actingAs($admin)->get(route('rewards.manage.index'))
            ->assertOk()
            ->assertSee('data-switch-open', false)
            ->assertSee('Switch off')
            ->assertSee('name="enabled" value="0"', false);

        $this->saveSwitch('0');

        $this->actingAs($admin)->get(route('rewards.manage.index'))
            ->assertOk()
            ->assertSee('Switch on')
            ->assertSee('name="enabled" value="1"', false);
    }

    public function test_the_dialog_reopens_only_after_a_refused_change(): void
    {
        config(['rewards.enabled' => true]);
        $admin = $this->userWith(['rewards.view', 'rewards.manage'], true);

        $this->actingAs($admin)->get(route('rewards.manage.index'))
            ->assertDontSee("getElementById('rewards-switch')?.showModal?.();", false);

        $this->actingAs($admin)->withSession(['reopen' => 'rewards-switch'])->get(route('rewards.manage.index'))
            ->assertSee("getElementById('rewards-switch')?.showModal?.();", false);

        $this->actingAs($admin)->post(route('rewards.manage.switch'), ['enabled' => '0', 'switch_reason' => 'short'])
            ->assertRedirect(route('rewards.manage.index'))
            ->assertSessionHasErrors('switch_reason');

        $this->assertTrue(RewardsFeature::enabled());
    }

    public function test_switching_from_the_page_shows_the_result_and_the_new_state(): void
    {
        config(['rewards.enabled' => true]);
        $admin = $this->userWith(['rewards.view', 'rewards.manage'], true);

        $this->actingAs($admin)->followingRedirects()
            ->post(route('rewards.manage.switch'), ['enabled' => '0', 'switch_reason' => 'Pausing while the vendor is down'])
            ->assertOk()
            ->assertSee('Rewards are now switched off.')
            ->assertSee('Rewards are OFF')
            ->assertSee('Switch on');

        $this->assertFalse(RewardsFeature::enabled());
    }
}
