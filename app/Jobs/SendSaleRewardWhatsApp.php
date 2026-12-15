<?php

namespace App\Jobs;

use App\Actions\WhatsApp\SendWhatsAppTemplate;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Support\Rewards\RewardClaimUrl;
use App\Support\Rewards\RewardsFeature;
use App\Support\Rewards\SaleReceiptUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Payload is encrypted so the raw claim token never sits in plain text in the
 * jobs or failed_jobs tables. Only the token hash is stored on the reward.
 */
class SendSaleRewardWhatsApp implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(public int $rewardId, public string $token)
    {
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(SendWhatsAppTemplate $sendTemplate): void
    {
        if (! RewardsFeature::enabled()) {
            Log::info('Reward send skipped: rewards are switched off.', ['reward_id' => $this->rewardId]);

            return;
        }

        if (! config('services.whatsapp.enabled')) {
            return;
        }

        $reward = CustomerReward::query()->with(['customer', 'sale'])->find($this->rewardId);

        if (
            $reward === null
            || $reward->sale === null
            || $reward->status !== CustomerReward::STATUS_PENDING
            || $reward->sent_at !== null
            || $reward->claim_expires_at === null
            || $reward->claim_expires_at->isPast()
            || ! hash_equals((string) $reward->claim_token_hash, hash('sha256', $this->token))
        ) {
            return;
        }

        $name = Str::before(trim((string) ($reward->customer?->name ?: 'Customer')), ' ');

        try {
            $sendTemplate(
                $reward->phone,
                (string) config('services.whatsapp.templates.sale_reward'),
                [
                    $name,
                    '₦'.number_format((float) $reward->reward_amount, 0),
                    SaleReceiptUrl::for($reward->sale),
                    RewardClaimUrl::for($this->token),
                ]
            );
        } catch (RequestException $exception) {
            $status = $exception->response->status();

            // Permanent client errors cannot succeed on retry. 429 and 5xx retry.
            if ($status >= 400 && $status < 500 && $status !== 429) {
                $this->fail($exception);

                return;
            }

            throw $exception;
        }

        DB::transaction(function () use ($reward): void {
            $reward->forceFill([
                'status' => CustomerReward::STATUS_SENT,
                'sent_at' => now(),
            ])->save();

            CustomerRewardEvent::query()->create([
                'customer_reward_id' => $reward->id,
                'actor_id' => null,
                'event_type' => 'sent',
                'details' => ['channel' => 'whatsapp'],
            ]);
        });
    }

    public function failed(Throwable $exception): void
    {
        $context = ['reward_id' => $this->rewardId, 'error' => $exception->getMessage()];

        if ($exception instanceof RequestException) {
            $context['status'] = $exception->response->status();
            $context['meta_error'] = $exception->response->json('error');
        }

        Log::error('WhatsApp reward message failed.', $context);

        try {
            CustomerRewardEvent::query()->create([
                'customer_reward_id' => $this->rewardId,
                'actor_id' => null,
                'event_type' => 'send_failed',
                'details' => ['status' => $context['status'] ?? null],
            ]);
        } catch (Throwable $e) {
            Log::warning('Could not record the reward send failure.', ['reward_id' => $this->rewardId]);
        }
    }
}
