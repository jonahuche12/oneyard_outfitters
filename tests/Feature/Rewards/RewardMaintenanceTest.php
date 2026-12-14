<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\ClaimSaleReward;
use App\Actions\Rewards\EvaluateSaleReward;
use App\Actions\Rewards\RequeryRewards;
use App\Jobs\DeliverSaleRewardJob;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardMaintenanceTest extends TestCase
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

    public function test_a_claim_stuck_for_ten_minutes_is_dispatched_again(): void
    {
        $reward = $this->claimed();
        DB::table('customer_rewards')->where('id', $reward->id)->update(['claimed_at' => now()->subMinutes(30)]);

        $this->assertSame(1, app(RequeryRewards::class)->redispatchStuckClaims());
        Queue::assertPushed(DeliverSaleRewardJob::class, 2);
    }

    public function test_a_fresh_claim_is_left_alone(): void
    {
        $this->claimed();

        $this->assertSame(0, app(RequeryRewards::class)->redispatchStuckClaims());
        Queue::assertPushed(DeliverSaleRewardJob::class, 1);
    }

    public function test_an_unknown_reward_over_24_hours_is_flagged_once(): void
    {
        $reward = $this->claimed();
        DB::table('customer_rewards')->where('id', $reward->id)->update([
            'status' => CustomerReward::STATUS_UNKNOWN,
            'updated_at' => now()->subHours(30),
        ]);

        $this->assertSame(1, app(RequeryRewards::class)->flagOldUnknowns());
        $this->assertSame(0, app(RequeryRewards::class)->flagOldUnknowns());

        $reward->refresh();
        $this->assertNotNull($reward->needs_review_at);
        $this->assertSame(CustomerReward::STATUS_UNKNOWN, $reward->status);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'flagged_for_review')->count());
    }

    public function test_a_recent_unknown_reward_is_not_flagged(): void
    {
        $reward = $this->claimed();
        DB::table('customer_rewards')->where('id', $reward->id)->update(['status' => CustomerReward::STATUS_UNKNOWN]);

        $this->assertSame(0, app(RequeryRewards::class)->flagOldUnknowns());
    }

    public function test_the_command_reports_all_three_counts(): void
    {
        $reward = $this->claimed();
        DB::table('customer_rewards')->where('id', $reward->id)->update(['claimed_at' => now()->subMinutes(30)]);

        $this->artisan('rewards:requery')
            ->expectsOutputToContain('Checked 0 reward(s); flagged 0; re-dispatched 1.')
            ->assertExitCode(0);
    }
}
