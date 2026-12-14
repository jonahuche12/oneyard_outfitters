<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardBellItemTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->artisan('rewards:seed-tiers');
    }

    private function user(array $slugs): User
    {
        $role = Role::query()->create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'description' => 'Test']);
        foreach ($slugs as $slug) {
            $p = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'description' => 'Test']);
            $role->permissions()->attach($p->id);
        }
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach($role->id);

        return $u;
    }

    private function reward(array $attrs = []): CustomerReward
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $reward->forceFill($attrs)->save();

        return $reward->fresh();
    }

    private function item(User $user): ?array
    {
        return collect(\App\Support\Notifications\NotificationFeed::forUser($user))->firstWhere('key', 'rewards-attention');
    }

    public function test_managers_see_a_count_of_failed_unknown_and_flagged_rewards(): void
    {
        $this->reward(['status' => CustomerReward::STATUS_FAILED]);

        $item = $this->item($this->user(['rewards.manage']));

        $this->assertNotNull($item);
        $this->assertStringContainsString('1 reward', $item['text']);
        $this->assertStringContainsString('tab=attention', $item['url']);
    }

    public function test_viewers_see_no_item(): void
    {
        $this->reward(['status' => CustomerReward::STATUS_FAILED]);

        $this->assertNull($this->item($this->user(['rewards.view'])));
    }

    public function test_no_item_when_nothing_needs_attention(): void
    {
        $this->reward();

        $this->assertNull($this->item($this->user(['rewards.manage'])));
    }
}
