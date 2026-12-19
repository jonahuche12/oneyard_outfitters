<?php

namespace App\Actions\Rewards;

use App\Jobs\SendSaleRewardEmail;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\User;
use App\Support\Rewards\RewardsFeature;
use App\Support\Rewards\Vendor\AirtimeVendors;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Sends a fresh claim link for a reward that has not been credited.
 * The link only ever goes to the contact details already on record.
 */
class ResendRewardLink
{
    public const MAX_RESENDS = 3;

    public const ELIGIBLE = [
        CustomerReward::STATUS_PENDING,
        CustomerReward::STATUS_SENT,
        CustomerReward::STATUS_EXPIRED,
        CustomerReward::STATUS_FAILED,
    ];

    /** @param  array<int, string>  $channels  email and or whatsapp */
    public function execute(User $actor, int $rewardId, string $reason, array $channels): CustomerReward
    {
        $actor = User::query()->find($actor->id);

        if (! $actor || ! $actor->is_active || ! $actor->hasPermission('rewards.manage')) {
            throw new AuthorizationException('You cannot resend reward links.');
        }

        if (! RewardsFeature::enabled()) {
            throw ValidationException::withMessages(['reward' => 'Rewards are switched off, so links cannot be resent.']);
        }

        $data = Validator::make(['reason' => $reason, 'channels' => $channels], [
            'reason' => ['required', 'string', 'min:10', 'max:300'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['in:email,whatsapp'],
        ], [
            'channels.required' => 'Choose at least one way to send the link.',
            'channels.min' => 'Choose at least one way to send the link.',
        ])->validate();

        $reason = trim($data['reason']);
        $channels = array_values(array_unique($data['channels']));

        $preview = CustomerReward::query()->with('customer')->find($rewardId);

        if (! $preview || ! in_array($preview->status, self::ELIGIBLE, true)) {
            throw ValidationException::withMessages(['reward' => $this->refusal($preview)]);
        }

        $this->checkChannels($preview, $channels);

        // A failed reward may already have been bought. Ask the vendor first.
        $result = null;

        if ($preview->status === CustomerReward::STATUS_FAILED) {
            $result = VendorResult::failed('No earlier purchase reference.');

            if (filled($preview->vendor_reference)) {
                try {
                    $result = AirtimeVendors::for($preview->vendor)->query((string) $preview->vendor_reference);
                } catch (Throwable $e) {
                    $result = VendorResult::unknown('Vendor query did not complete.');
                }
            }

            if ($result->status === VendorResult::UNKNOWN) {
                throw ValidationException::withMessages([
                    'reward' => 'The vendor could not confirm the earlier purchase. Try again later.',
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $rewardId, $reason, $channels, $preview, $result): CustomerReward {
            $reward = CustomerReward::query()->lockForUpdate()->find($rewardId);

            if (
                ! $reward
                || $reward->status !== $preview->status
                || $reward->vendor_reference !== $preview->vendor_reference
            ) {
                throw ValidationException::withMessages(['reward' => 'This reward changed. Reload and try again.']);
            }

            if ($result !== null && $result->status === VendorResult::DELIVERED) {
                $reward->forceFill([
                    'status' => CustomerReward::STATUS_DELIVERED,
                    'delivered_at' => now(),
                    'failure_reason' => null,
                ])->save();

                $this->event($reward->id, $actor->id, 'delivered', ['via' => 'resend_check', 'reason' => $reason]);

                return $reward;
            }

            $resends = CustomerRewardEvent::query()
                ->where('customer_reward_id', $reward->id)
                ->where('event_type', 'link_resent')
                ->count();

            if ($resends >= self::MAX_RESENDS) {
                throw ValidationException::withMessages(['reward' => 'This reward has reached the resend limit.']);
            }

            $token = Str::random(40);
            $wasFailed = $reward->status === CustomerReward::STATUS_FAILED;

            $details = [
                'reason' => $reason,
                'channels' => $channels,
                'old_status' => $reward->status,
                'attempt' => $resends + 1,
            ];

            $fill = [
                'status' => CustomerReward::STATUS_PENDING,
                'sent_at' => null,
                'claim_token_hash' => hash('sha256', $token),
                'claim_expires_at' => now()->addDays((int) config('rewards.claim_days', 7)),
            ];

            if ($wasFailed) {
                $details['old_reference'] = $reward->vendor_reference;
                $details['old_failure_reason'] = $reward->failure_reason;

                $fill += [
                    'network' => null,
                    'product_type' => null,
                    'claimed_at' => null,
                    'vendor_reference' => null,
                    'failure_reason' => null,
                ];
            }

            $reward->forceFill($fill)->save();

            $this->event($reward->id, $actor->id, 'link_resent', $details);

            $id = (int) $reward->id;

            if (in_array('whatsapp', $channels, true)) {
                DB::afterCommit(fn () => SendSaleRewardWhatsApp::dispatch($id, $token));
            }

            if (in_array('email', $channels, true)) {
                DB::afterCommit(fn () => SendSaleRewardEmail::dispatch($id, $token));
            }

            return $reward;
        });
    }

    /** @param  array<int, string>  $channels */
    private function checkChannels(CustomerReward $reward, array $channels): void
    {
        if (in_array('email', $channels, true) && trim((string) $reward->customer?->email) === '') {
            throw ValidationException::withMessages(['channels' => 'This customer has no email address on file.']);
        }

        if (in_array('whatsapp', $channels, true) && ! config('services.whatsapp.enabled')) {
            throw ValidationException::withMessages(['channels' => 'WhatsApp sending is switched off.']);
        }
    }

    private function refusal(?CustomerReward $reward): string
    {
        if (! $reward) {
            return 'Reward not found.';
        }

        return match ($reward->status) {
            CustomerReward::STATUS_UNKNOWN => 'The vendor result is still being confirmed. Try again once it settles.',
            CustomerReward::STATUS_CLAIMED, CustomerReward::STATUS_DELIVERING => 'Delivery is in progress, so the link cannot be resent.',
            CustomerReward::STATUS_DELIVERED => 'This reward was already delivered.',
            CustomerReward::STATUS_CANCELLED => 'This reward was cancelled.',
            default => 'This reward cannot have its link resent.',
        };
    }

    /** @param  array<string, mixed>  $details */
    private function event(int $rewardId, int $actorId, string $type, array $details): void
    {
        CustomerRewardEvent::query()->create([
            'customer_reward_id' => $rewardId,
            'actor_id' => $actorId,
            'event_type' => $type,
            'details' => $details,
        ]);
    }
}
