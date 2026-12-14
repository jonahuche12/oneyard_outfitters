<?php

namespace App\Jobs;

use App\Mail\SaleRewardLink;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Support\Rewards\RewardClaimUrl;
use App\Support\Rewards\SaleReceiptUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Encrypted so the raw claim token never sits in plain text in the queue tables. */
class SendSaleRewardEmail implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public function __construct(public int $rewardId, public string $token)
    {
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function middleware(): array
    {
        return [(new RateLimited('mail'))->releaseAfter(2)];
    }

    public function handle(): void
    {
        $reward = CustomerReward::query()->with(['customer', 'sale'])->find($this->rewardId);

        if (
            $reward === null
            || $reward->sale === null
            || ! in_array($reward->status, [CustomerReward::STATUS_PENDING, CustomerReward::STATUS_SENT], true)
            || $reward->claim_expires_at === null
            || $reward->claim_expires_at->isPast()
            || ! hash_equals((string) $reward->claim_token_hash, hash('sha256', $this->token))
            || CustomerRewardEvent::query()->where('customer_reward_id', $reward->id)->where('event_type', 'emailed')->exists()
        ) {
            return;
        }

        $email = trim((string) $reward->customer?->email);

        if ($email === '') {
            return;
        }

        Mail::to($email)->send(new SaleRewardLink(
            $reward,
            RewardClaimUrl::for($this->token),
            SaleReceiptUrl::for($reward->sale),
        ));

        CustomerRewardEvent::query()->create([
            'customer_reward_id' => $reward->id,
            'actor_id' => null,
            'event_type' => 'emailed',
            'details' => ['channel' => 'email'],
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Reward email failed.', ['reward_id' => $this->rewardId, 'error' => $exception->getMessage()]);

        try {
            CustomerRewardEvent::query()->create([
                'customer_reward_id' => $this->rewardId,
                'actor_id' => null,
                'event_type' => 'email_failed',
                'details' => [],
            ]);
        } catch (Throwable $e) {
            Log::warning('Could not record the reward email failure.', ['reward_id' => $this->rewardId]);
        }
    }
}
