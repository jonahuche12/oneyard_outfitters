<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Jobs\SendSaleRewardEmail;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Mail\SaleRewardLink;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SendSaleRewardEmailTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
    }

    /** @return array{0: CustomerReward, 1: string} */
    private function pending(?string $email = 'ada@example.com'): array
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store, ['email' => $email]);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardEmail::class)->first()->token;

        return [$reward->fresh(), $token];
    }

    public function test_creation_queues_both_channels_with_the_same_token_and_stores_only_the_hash(): void
    {
        [$reward, $token] = $this->pending();

        Queue::assertPushed(SendSaleRewardWhatsApp::class, 1);
        Queue::assertPushed(SendSaleRewardEmail::class, 1);
        $this->assertSame($token, Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token);
        $this->assertSame(hash('sha256', $token), $reward->claim_token_hash);
    }

    public function test_the_email_is_sent_once_with_the_claim_link(): void
    {
        [$reward, $token] = $this->pending();
        Mail::fake();

        (new SendSaleRewardEmail($reward->id, $token))->handle();
        (new SendSaleRewardEmail($reward->id, $token))->handle();

        Mail::assertSent(SaleRewardLink::class, 1);
        Mail::assertSent(SaleRewardLink::class, fn ($m) => $m->hasTo('ada@example.com')
            && str_contains($m->claimUrl, '/rewards/claim/'.$token)
            && str_contains($m->receiptUrl, '/receipts/'));
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'emailed')->count());
    }

    public function test_no_email_address_means_nothing_is_sent(): void
    {
        [$reward, $token] = $this->pending(null);
        Mail::fake();

        (new SendSaleRewardEmail($reward->id, $token))->handle();

        Mail::assertNothingSent();
        $this->assertSame(0, CustomerRewardEvent::query()->where('event_type', 'emailed')->count());
    }

    public function test_cancelled_expired_or_wrong_token_rewards_are_skipped(): void
    {
        [$reward, $token] = $this->pending();
        Mail::fake();

        (new SendSaleRewardEmail($reward->id, 'wrong-token'))->handle();

        $reward->forceFill(['claim_expires_at' => now()->subMinute()])->save();
        (new SendSaleRewardEmail($reward->id, $token))->handle();

        $reward->forceFill(['claim_expires_at' => now()->addDay(), 'status' => CustomerReward::STATUS_CANCELLED])->save();
        (new SendSaleRewardEmail($reward->id, $token))->handle();

        Mail::assertNothingSent();
    }

    public function test_a_reward_already_marked_sent_by_whatsapp_still_gets_its_email(): void
    {
        [$reward, $token] = $this->pending();
        $reward->forceFill(['status' => CustomerReward::STATUS_SENT, 'sent_at' => now()])->save();
        Mail::fake();

        (new SendSaleRewardEmail($reward->id, $token))->handle();

        Mail::assertSent(SaleRewardLink::class, 1);
    }

    public function test_a_failure_is_recorded_as_an_event(): void
    {
        [$reward] = $this->pending();

        (new SendSaleRewardEmail($reward->id, 'x'))->failed(new \RuntimeException('smtp down'));

        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'email_failed')->count());
    }
}
