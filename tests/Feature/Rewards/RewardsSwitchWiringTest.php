<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Jobs\SendSaleRewardEmail;
use App\Mail\SaleRewardLink;
use App\Models\RewardSetting;
use App\Support\Rewards\RewardsFeature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardsSwitchWiringTest extends TestCase
{
    use BuildsRewardWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers')->assertSuccessful();
    }

    private function saveSwitch(string $value): void
    {
        RewardSetting::query()->updateOrCreate(['name' => RewardsFeature::SETTING], ['value' => $value]);
    }

    private function newSaleId(): int
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store, ['email' => 'ada@example.com']);

        return $this->rewardSale($coord, $store, $item, $customer, '12000')->id;
    }

    public function test_a_saved_off_stops_a_new_reward_from_getting_a_claim_link(): void
    {
        Queue::fake();
        config(['rewards.enabled' => false]);
        $saleId = $this->newSaleId();

        config(['rewards.enabled' => true]);
        $this->saveSwitch('0');

        $reward = app(EvaluateSaleReward::class)->execute($saleId);

        $this->assertNotNull($reward);
        $this->assertNull($reward->fresh()->claim_token_hash);
        Queue::assertNothingPushed();
    }

    public function test_a_saved_on_issues_the_link_even_when_env_is_off(): void
    {
        Queue::fake();
        config(['rewards.enabled' => false]);
        $saleId = $this->newSaleId();

        $this->saveSwitch('1');

        $reward = app(EvaluateSaleReward::class)->execute($saleId);

        $this->assertNotNull($reward->fresh()->claim_token_hash);
        Queue::assertPushed(SendSaleRewardEmail::class, 1);
    }

    public function test_a_queued_email_does_nothing_while_off_and_sends_once_back_on(): void
    {
        Queue::fake();
        config(['rewards.enabled' => false]);
        $saleId = $this->newSaleId();

        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($saleId);
        $token = Queue::pushed(SendSaleRewardEmail::class)->first()->token;

        Mail::fake();
        $this->saveSwitch('0');
        (new SendSaleRewardEmail($reward->id, $token))->handle();
        Mail::assertNothingSent();

        $this->saveSwitch('1');
        (new SendSaleRewardEmail($reward->id, $token))->handle();
        Mail::assertSent(SaleRewardLink::class, 1);
    }
}
