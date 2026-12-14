<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\ClaimSaleReward;
use App\Actions\Rewards\DeliverReward;
use App\Actions\Rewards\EvaluateSaleReward;
use App\Actions\Rewards\RetryRewardDelivery;
use App\Jobs\DeliverSaleRewardJob;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Rewards\Vendor\AirtimeVendor;
use App\Support\Rewards\Vendor\FakeAirtimeVendor;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RetryRewardDeliveryTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
    }

    private function bind(array $purchase = [], array $query = []): FakeAirtimeVendor
    {
        $fake = new FakeAirtimeVendor($purchase, $query);
        app()->instance(AirtimeVendor::class, $fake);

        return $fake;
    }

    private function failedReward(): CustomerReward
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token;
        app(ClaimSaleReward::class)->execute($token, 'mtn', 'airtime');
        $this->bind([VendorResult::failed('Insufficient float')]);
        app(DeliverReward::class)->execute($reward->id);

        return $reward->fresh();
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

        return $user;
    }

    private function reason(): string
    {
        return 'Float topped up, retrying';
    }

    public function test_a_failed_reward_is_retried_with_the_old_reference_archived(): void
    {
        $reward = $this->failedReward();
        $old = $reward->vendor_reference;
        $this->bind([], [VendorResult::failed('not bought')]);

        $result = app(RetryRewardDelivery::class)->execute($this->manager(), $reward->id, $this->reason());

        $this->assertSame(CustomerReward::STATUS_CLAIMED, $result->status);
        $this->assertNull($result->fresh()->vendor_reference);
        Queue::assertPushed(DeliverSaleRewardJob::class, 2);
        $event = CustomerRewardEvent::query()->where('event_type', 'retry_requested')->firstOrFail();
        $this->assertSame($old, $event->details['old_reference']);
        $this->assertSame(1, $event->details['attempt']);
    }

    public function test_a_vendor_that_says_delivered_settles_without_rebuying(): void
    {
        $reward = $this->failedReward();
        $fake = $this->bind([], [VendorResult::delivered()]);

        app(RetryRewardDelivery::class)->execute($this->manager(), $reward->id, $this->reason());

        $this->assertSame(CustomerReward::STATUS_DELIVERED, $reward->fresh()->status);
        $this->assertSame([], $fake->purchases);
        Queue::assertPushed(DeliverSaleRewardJob::class, 1);
    }

    public function test_an_unclear_vendor_answer_refuses_the_retry(): void
    {
        $reward = $this->failedReward();
        $this->bind([], [VendorResult::unknown('slow')]);

        $this->expectException(ValidationException::class);
        try {
            app(RetryRewardDelivery::class)->execute($this->manager(), $reward->id, $this->reason());
        } finally {
            $this->assertSame(CustomerReward::STATUS_FAILED, $reward->fresh()->status);
        }
    }

    public function test_the_fourth_retry_is_refused(): void
    {
        $reward = $this->failedReward();
        foreach (range(1, 3) as $n) {
            CustomerRewardEvent::query()->create([
                'customer_reward_id' => $reward->id, 'actor_id' => null,
                'event_type' => 'retry_requested', 'details' => ['attempt' => $n],
            ]);
        }
        $this->bind([], [VendorResult::failed('no')]);

        $this->expectException(ValidationException::class);
        app(RetryRewardDelivery::class)->execute($this->manager(), $reward->id, $this->reason());
    }

    public function test_only_failed_rewards_can_be_retried(): void
    {
        $reward = $this->failedReward();
        $reward->forceFill(['status' => CustomerReward::STATUS_DELIVERED])->save();

        $this->expectException(ValidationException::class);
        app(RetryRewardDelivery::class)->execute($this->manager(), $reward->id, $this->reason());
    }

    public function test_a_short_reason_is_refused(): void
    {
        $reward = $this->failedReward();

        $this->expectException(ValidationException::class);
        app(RetryRewardDelivery::class)->execute($this->manager(), $reward->id, 'too short');
    }

    public function test_users_without_permission_or_inactive_are_refused(): void
    {
        $reward = $this->failedReward();
        $plain = User::factory()->create(['is_active' => true]);

        try {
            app(RetryRewardDelivery::class)->execute($plain, $reward->id, $this->reason());
            $this->fail('expected refusal');
        } catch (AuthorizationException $e) {
            $this->assertSame(CustomerReward::STATUS_FAILED, $reward->fresh()->status);
        }

        $inactive = $this->manager();
        $inactive->forceFill(['is_active' => false])->save();
        $this->expectException(AuthorizationException::class);
        app(RetryRewardDelivery::class)->execute($inactive, $reward->id, $this->reason());
    }

    public function test_the_person_who_recorded_the_sale_cannot_retry_it(): void
    {
        $reward = $this->failedReward();
        $recorder = User::query()->findOrFail($reward->recorded_by);
        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'rewards.manage'],
            ['name' => 'Manage Rewards', 'description' => 'Test']
        );
        $role = Role::query()->create(['name' => 'Self', 'slug' => 'self-r', 'description' => 'Test']);
        $role->permissions()->attach($permission->id);
        $recorder->roles()->attach($role->id);
        $this->bind([], [VendorResult::failed('no')]);

        $this->expectException(AuthorizationException::class);
        app(RetryRewardDelivery::class)->execute($recorder, $reward->id, $this->reason());
    }
}
