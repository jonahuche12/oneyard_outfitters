<?php

namespace Tests\Feature\Rewards;

use App\Models\CustomerReward;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CustomerRewardPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $slugs, bool $active = true): User
    {
        $role = Role::query()->create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'description' => 'Test']);
        foreach ($slugs as $slug) {
            $p = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'description' => 'Test']);
            $role->permissions()->attach($p->id);
        }
        $user = User::factory()->create(['is_active' => $active]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function reward(string $status = 'failed', ?int $recordedBy = null): CustomerReward
    {
        return new CustomerReward(['status' => $status, 'recorded_by' => $recordedBy]);
    }

    public function test_viewing_needs_view_or_manage_and_an_active_user(): void
    {
        $this->assertTrue(Gate::forUser($this->user(['rewards.view']))->allows('viewAny', CustomerReward::class));
        $this->assertTrue(Gate::forUser($this->user(['rewards.manage']))->allows('viewAny', CustomerReward::class));
        $this->assertFalse(Gate::forUser($this->user([]))->allows('viewAny', CustomerReward::class));
        $this->assertFalse(Gate::forUser($this->user(['rewards.view'], false))->allows('viewAny', CustomerReward::class));
        $this->assertTrue(Gate::forUser($this->user(['rewards.view']))->allows('view', $this->reward()));
    }

    public function test_a_viewer_cannot_retry_but_a_manager_can_retry_failed_rewards_only(): void
    {
        $viewer = $this->user(['rewards.view']);
        $manager = $this->user(['rewards.manage']);

        $this->assertFalse(Gate::forUser($viewer)->allows('retry', $this->reward()));
        $this->assertTrue(Gate::forUser($manager)->allows('retry', $this->reward()));
        $this->assertFalse(Gate::forUser($manager)->allows('retry', $this->reward('delivered')));
    }

    public function test_the_recorder_of_the_sale_cannot_retry_and_inactive_managers_cannot(): void
    {
        $manager = $this->user(['rewards.manage']);
        $this->assertFalse(Gate::forUser($manager)->allows('retry', $this->reward('failed', $manager->id)));

        $inactive = $this->user(['rewards.manage'], false);
        $this->assertFalse(Gate::forUser($inactive)->allows('retry', $this->reward()));
    }
}
