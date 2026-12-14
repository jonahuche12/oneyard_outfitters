<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\ClaimSaleReward;
use App\Actions\Rewards\DeliverReward;
use App\Actions\Rewards\EvaluateSaleReward;
use App\Jobs\DeliverSaleRewardJob;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Support\Rewards\Vendor\AirtimeVendor;
use App\Support\Rewards\Vendor\FakeAirtimeVendor;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class DeliverRewardTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
    }

    private function claimed(): CustomerReward
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token;
        app(ClaimSaleReward::class)->execute($token, 'mtn', 'airtime');

        return $reward->fresh();
    }

    private function vendor(array $purchase = [], array $query = []): FakeAirtimeVendor
    {
        $fake = new FakeAirtimeVendor($purchase, $query);
        app()->instance(AirtimeVendor::class, $fake);

        return $fake;
    }

    public function test_claiming_queues_one_delivery_job(): void
    {
        $this->claimed();
        Queue::assertPushed(DeliverSaleRewardJob::class, 1);
    }

    public function test_a_delivered_purchase_settles_the_reward(): void
    {
        $reward = $this->claimed();
        $fake = $this->vendor();

        app(DeliverReward::class)->execute($reward->id);

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_DELIVERED, $reward->status);
        $this->assertNotNull($reward->delivered_at);
        $this->assertNotNull($reward->vendor_reference);
        $this->assertCount(1, $fake->purchases);
        $this->assertSame($reward->phone, $fake->purchases[0]['phone']);
        $this->assertSame('mtn', $fake->purchases[0]['network']);
        $this->assertSame('200.00', $fake->purchases[0]['amount']);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'delivered')->count());
    }

    public function test_a_failed_purchase_keeps_the_reason_and_reference(): void
    {
        $reward = $this->claimed();
        $this->vendor([VendorResult::failed('Insufficient float')]);

        app(DeliverReward::class)->execute($reward->id);

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_FAILED, $reward->status);
        $this->assertSame('Insufficient float', $reward->failure_reason);
        $this->assertNotNull($reward->vendor_reference);
    }

    public function test_an_unknown_result_or_a_thrown_error_becomes_unknown(): void
    {
        $reward = $this->claimed();
        $this->vendor([new \RuntimeException('timeout')]);

        app(DeliverReward::class)->execute($reward->id);

        $this->assertSame(CustomerReward::STATUS_UNKNOWN, $reward->fresh()->status);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'delivery_unknown')->count());
    }

    public function test_a_second_run_never_buys_again(): void
    {
        $reward = $this->claimed();
        $fake = $this->vendor();

        app(DeliverReward::class)->execute($reward->id);
        app(DeliverReward::class)->execute($reward->id);

        $this->assertCount(1, $fake->purchases);
    }

    public function test_a_reward_that_is_not_claimed_is_not_delivered(): void
    {
        $reward = $this->claimed();
        $reward->forceFill(['status' => CustomerReward::STATUS_CANCELLED])->save();
        $fake = $this->vendor();

        app(DeliverReward::class)->execute($reward->id);

        $this->assertSame([], $fake->purchases);
    }

    public function test_requery_settles_an_unknown_reward_using_the_same_reference(): void
    {
        $reward = $this->claimed();
        $this->vendor([VendorResult::unknown('slow')], [VendorResult::delivered()]);
        app(DeliverReward::class)->execute($reward->id);
        $reference = $reward->fresh()->vendor_reference;

        $this->artisan('rewards:requery')->assertExitCode(0);

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_DELIVERED, $reward->status);
        $this->assertSame($reference, $reward->vendor_reference);
    }

    public function test_requery_leaves_a_still_unknown_reward_and_ignores_fresh_delivering_ones(): void
    {
        $reward = $this->claimed();
        $fake = $this->vendor([VendorResult::unknown('slow')], [VendorResult::unknown('still pending')]);
        app(DeliverReward::class)->execute($reward->id);

        $this->artisan('rewards:requery')->assertExitCode(0);
        $this->assertSame(CustomerReward::STATUS_UNKNOWN, $reward->fresh()->status);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'delivery_unknown')->count());

        $reward->forceFill(['status' => CustomerReward::STATUS_DELIVERING])->save();
        $before = count($fake->queries);
        $this->artisan('rewards:requery');
        $this->assertSame($before, count($fake->queries));

        DB::table('customer_rewards')->where('id', $reward->id)->update(['updated_at' => now()->subMinutes(30)]);
        $this->artisan('rewards:requery');
        $this->assertSame($before + 1, count($fake->queries));
    }
}
