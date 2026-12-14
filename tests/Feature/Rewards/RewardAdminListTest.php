<?php

namespace Tests\Feature\Rewards;

use App\Models\CustomerReward;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardAdminListTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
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

    private function reward(string $status, string $price = '12000'): CustomerReward
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), $price);
        config(['rewards.enabled' => true]);
        $reward = app(\App\Actions\Rewards\EvaluateSaleReward::class)->execute($sale->id);
        $reward->forceFill(['status' => $status])->save();

        return $reward->fresh();
    }

    public function test_access_needs_the_view_permission(): void
    {
        $this->actingAs($this->user([]))->get(route('rewards.manage.index'))->assertForbidden();
        $this->actingAs($this->user(['rewards.view']))->get(route('rewards.manage.index'))->assertOk();
        auth()->logout();
        $this->get(route('rewards.manage.index'))->assertRedirect();
    }

    public function test_tabs_split_failed_and_delivered_rewards_and_show_a_masked_phone(): void
    {
        $failed = $this->reward('failed');
        $viewer = $this->user(['rewards.view']);

        $response = $this->actingAs($viewer)->get(route('rewards.manage.index', ['tab' => 'attention']))->assertOk();
        $response->assertSee($failed->sale->sale_number)->assertSee('****');
        $response->assertDontSee($failed->phone);

        $this->actingAs($viewer)->get(route('rewards.manage.index', ['tab' => 'delivered']))
            ->assertOk()->assertDontSee($failed->sale->sale_number);
    }

    public function test_search_finds_by_sale_number_and_last_four_digits(): void
    {
        $reward = $this->reward('failed');
        $viewer = $this->user(['rewards.view']);

        $this->actingAs($viewer)->get(route('rewards.manage.index', ['tab' => 'all', 'q' => $reward->sale->sale_number]))
            ->assertOk()->assertSee($reward->sale->sale_number);
        $this->actingAs($viewer)->get(route('rewards.manage.index', ['tab' => 'all', 'q' => substr($reward->phone, -4)]))
            ->assertOk()->assertSee($reward->sale->sale_number);
        $this->actingAs($viewer)->get(route('rewards.manage.index', ['tab' => 'all', 'q' => 'NOSUCHSALE']))
            ->assertOk()->assertDontSee($reward->sale->sale_number);
    }
}
