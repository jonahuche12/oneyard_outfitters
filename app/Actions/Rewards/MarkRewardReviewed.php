<?php

namespace App\Actions\Rewards;

use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MarkRewardReviewed
{
    public function execute(User $actor, int $rewardId, string $note): CustomerReward
    {
        $actor = User::query()->find($actor->id);

        if (! $actor || ! $actor->is_active || ! $actor->hasPermission('rewards.manage')) {
            throw new AuthorizationException('You cannot review rewards.');
        }

        $note = trim(Validator::make(['review_note' => $note], [
            'review_note' => ['required', 'string', 'min:10', 'max:300'],
        ])->validate()['review_note']);

        return DB::transaction(function () use ($actor, $rewardId, $note): CustomerReward {
            $reward = CustomerReward::query()->lockForUpdate()->find($rewardId);

            if (! $reward || $reward->needs_review_at === null) {
                throw ValidationException::withMessages(['review_note' => 'This reward is not flagged for review.']);
            }

            if ((int) $reward->recorded_by === (int) $actor->id) {
                throw new AuthorizationException('You cannot review a reward for a sale you recorded.');
            }

            $old = $reward->review_reason;

            $reward->forceFill(['needs_review_at' => null, 'review_reason' => null])->save();

            CustomerRewardEvent::query()->create([
                'customer_reward_id' => $reward->id,
                'actor_id' => $actor->id,
                'event_type' => 'review_cleared',
                'details' => ['reason' => $note, 'old_review_reason' => $old],
            ]);

            return $reward;
        });
    }
}
