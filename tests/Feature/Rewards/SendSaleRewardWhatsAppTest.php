<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Actions\WhatsApp\SendWhatsAppTemplate;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SendSaleRewardWhatsAppTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
    }

    private function fakeSender(): object
    {
        $fake = new class extends SendWhatsAppTemplate {
            public array $calls = [];
            public ?\Throwable $throw = null;

            public function __invoke(string $to, string $template, array $bodyParameters): array
            {
                if ($this->throw) {
                    throw $this->throw;
                }
                $this->calls[] = compact('to', 'template', 'bodyParameters');

                return [];
            }
        };
        app()->instance(SendWhatsAppTemplate::class, $fake);

        return $fake;
    }

    /** @return array{0: CustomerReward, 1: string} */
    private function pendingReward(): array
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');

        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $this->assertNotNull($reward);

        $job = Queue::pushed(SendSaleRewardWhatsApp::class)->first();
        $this->assertNotNull($job);

        return [$reward->fresh(), $job->token];
    }

    public function test_creating_a_reward_stores_only_the_hash_and_queues_one_job(): void
    {
        [$reward, $token] = $this->pendingReward();

        $this->assertSame(hash('sha256', $token), $reward->claim_token_hash);
        $this->assertNotSame($token, $reward->claim_token_hash);
        $this->assertTrue($reward->claim_expires_at->between(now()->addDays(6), now()->addDays(8)));

        app(EvaluateSaleReward::class)->execute($reward->stock_sale_id);
        Queue::assertPushed(SendSaleRewardWhatsApp::class, 1);
    }

    public function test_no_token_or_job_when_rewards_are_disabled(): void
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');

        config(['rewards.enabled' => false]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);

        $this->assertNull($reward->fresh()->claim_token_hash);
        Queue::assertNothingPushed();
    }

    public function test_the_job_sends_the_message_and_marks_the_reward_sent_once(): void
    {
        [$reward, $token] = $this->pendingReward();
        config(['services.whatsapp.enabled' => true]);
        $fake = $this->fakeSender();

        $job = new SendSaleRewardWhatsApp($reward->id, $token);
        $job->handle($fake);
        $job->handle($fake);

        $this->assertCount(1, $fake->calls);
        $call = $fake->calls[0];
        $this->assertSame($reward->phone, $call['to']);
        $this->assertSame('₦200', $call['bodyParameters'][1]);
        $this->assertStringContainsString('/receipts/', $call['bodyParameters'][2]);
        $this->assertStringContainsString('/rewards/claim/'.$token, $call['bodyParameters'][3]);

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_SENT, $reward->status);
        $this->assertNotNull($reward->sent_at);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'sent')->count());
    }

    public function test_nothing_is_sent_when_whatsapp_is_disabled(): void
    {
        [$reward, $token] = $this->pendingReward();
        config(['services.whatsapp.enabled' => false]);
        $fake = $this->fakeSender();

        (new SendSaleRewardWhatsApp($reward->id, $token))->handle($fake);

        $this->assertSame([], $fake->calls);
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->fresh()->status);
    }

    public function test_a_cancelled_expired_or_wrong_token_reward_is_skipped(): void
    {
        [$reward, $token] = $this->pendingReward();
        config(['services.whatsapp.enabled' => true]);
        $fake = $this->fakeSender();

        (new SendSaleRewardWhatsApp($reward->id, 'wrong-token'))->handle($fake);

        $reward->forceFill(['claim_expires_at' => now()->subMinute()])->save();
        (new SendSaleRewardWhatsApp($reward->id, $token))->handle($fake);

        $reward->forceFill(['claim_expires_at' => now()->addDay(), 'status' => CustomerReward::STATUS_CANCELLED])->save();
        (new SendSaleRewardWhatsApp($reward->id, $token))->handle($fake);

        $this->assertSame([], $fake->calls);
    }

    public function test_a_permanent_client_error_is_not_retried_and_a_server_error_is(): void
    {
        [$reward, $token] = $this->pendingReward();
        config(['services.whatsapp.enabled' => true]);
        $fake = $this->fakeSender();

        $fake->throw = new RequestException(new Response(new PsrResponse(400, [], '{}')));
        (new SendSaleRewardWhatsApp($reward->id, $token))->handle($fake);
        $this->assertNull($reward->fresh()->sent_at);

        $fake->throw = new RequestException(new Response(new PsrResponse(500, [], '{}')));
        $this->expectException(RequestException::class);
        (new SendSaleRewardWhatsApp($reward->id, $token))->handle($fake);
    }
}
