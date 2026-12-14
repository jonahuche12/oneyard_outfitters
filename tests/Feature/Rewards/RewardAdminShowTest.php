<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\ClaimSaleReward;
use App\Actions\Rewards\DeliverReward;
use App\Actions\Rewards\EvaluateSaleReward;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Rewards\Vendor\AirtimeVendor;
use App\Support\Rewards\Vendor\FakeAirtimeVendor;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardAdminShowTest extends TestCase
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

    private function failed(array $query = []): CustomerReward
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token;
        app(ClaimSaleReward::class)->execute($token, 'mtn', 'airtime');
        app()->instance(AirtimeVendor::class, new FakeAirtimeVendor([VendorResult::failed('Insufficient float')], $query));
        app(DeliverReward::class)->execute($reward->id);

        return $reward->fresh();
    }

    public function test_the_page_shows_the_timeline_and_never_the_token_hash_or_full_phone(): void
    {
        $reward = $this->failed();
        $reward->forceFill(['claim_token_hash' => hash('sha256', 'x')])->save();

        $response = $this->actingAs($this->user(['rewards.view']))->get(route('rewards.manage.show', $reward))->assertOk();
        $response->assertSee('delivery failed')->assertSee('Insufficient float');
        $response->assertDontSee(hash('sha256', 'x'))->assertDontSee($reward->phone);
    }

    public function test_the_retry_button_shows_only_to_a_manager_on_a_failed_reward(): void
    {
        $reward = $this->failed();

        $this->actingAs($this->user(['rewards.view']))->get(route('rewards.manage.show', $reward))->assertDontSee('Retry delivery');
        $this->actingAs($this->user(['rewards.manage']))->get(route('rewards.manage.show', $reward))->assertSee('Retry delivery');
        $this->actingAs($this->user([]))->get(route('rewards.manage.show', $reward))->assertForbidden();
    }

    public function test_a_manager_can_retry_and_the_reward_returns_to_claimed(): void
    {
        $reward = $this->failed([VendorResult::failed('no')]);

        $this->actingAs($this->user(['rewards.manage']))
            ->post(route('rewards.manage.retry', $reward), ['reason' => 'Float topped up, retrying'])
            ->assertRedirect(route('rewards.manage.show', $reward));

        $this->assertSame(CustomerReward::STATUS_CLAIMED, $reward->fresh()->status);
    }

    public function test_a_short_reason_is_refused_and_the_dialog_reopens(): void
    {
        $reward = $this->failed([VendorResult::failed('no')]);

        $this->actingAs($this->user(['rewards.manage']))
            ->post(route('rewards.manage.retry', $reward), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(CustomerReward::STATUS_FAILED, $reward->fresh()->status);
    }

    public function test_a_viewer_and_the_sales_recorder_cannot_retry(): void
    {
        $reward = $this->failed([VendorResult::failed('no')]);

        $this->actingAs($this->user(['rewards.view']))
            ->post(route('rewards.manage.retry', $reward), ['reason' => 'Float topped up, retrying'])->assertForbidden();

        $recorder = User::query()->findOrFail($reward->recorded_by);
        $role = Role::query()->create(['name' => 'Rec', 'slug' => 'rec-r', 'description' => 'Test']);
        $role->permissions()->attach(Permission::query()->firstOrCreate(['slug' => 'rewards.manage'], ['name' => 'm', 'description' => 'Test'])->id);
        $recorder->roles()->attach($role->id);

        $this->actingAs($recorder)
            ->post(route('rewards.manage.retry', $reward), ['reason' => 'Float topped up, retrying'])->assertForbidden();
        $this->assertSame(CustomerReward::STATUS_FAILED, $reward->fresh()->status);
    }
}
