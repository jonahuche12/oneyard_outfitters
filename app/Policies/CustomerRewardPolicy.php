<?php

namespace App\Policies;

use App\Models\CustomerReward;
use App\Models\User;

class CustomerRewardPolicy
{
    public const VIEW_PERMISSION = 'rewards.view';
    public const MANAGE_PERMISSION = 'rewards.manage';
    public const SETTINGS_PERMISSION = 'rewards.settings';

    public function viewAny(User $user): bool
    {
        return $user->is_active
            && ($user->hasPermission(self::VIEW_PERMISSION) || $user->hasPermission(self::MANAGE_PERMISSION));
    }

    public function view(User $user, CustomerReward $reward): bool
    {
        return $this->viewAny($user);
    }

    /** Matches RetryRewardDelivery: manage permission, failed reward, not the sale's recorder. */
    public function retry(User $user, CustomerReward $reward): bool
    {
        return $user->is_active
            && $user->hasPermission(self::MANAGE_PERMISSION)
            && $reward->status === CustomerReward::STATUS_FAILED
            && (int) $reward->recorded_by !== (int) $user->id;
    }

    /** Clearing a review flag: manage permission, a flagged reward, not the sale's recorder. */
    public function markReviewed(User $user, CustomerReward $reward): bool
    {
        return $user->is_active
            && $user->hasPermission(self::MANAGE_PERMISSION)
            && $reward->needs_review_at !== null
            && (int) $reward->recorded_by !== (int) $user->id;
    }

    /** Resending a claim link: manage permission, an uncredited reward, under the resend limit. */
    public function resendLink(User $user, CustomerReward $reward): bool
    {
        return $user->is_active
            && $user->hasPermission(self::MANAGE_PERMISSION)
            && in_array($reward->status, [
                CustomerReward::STATUS_PENDING,
                CustomerReward::STATUS_SENT,
                CustomerReward::STATUS_EXPIRED,
                CustomerReward::STATUS_FAILED,
            ], true)
            && $reward->events()->where('event_type', 'link_resent')->count() < \App\Actions\Rewards\ResendRewardLink::MAX_RESENDS;
    }

    /** Switching the rewards feature on or off is for a super admin only. */
    public function switchFeature(User $user): bool
    {
        return $user->is_active && $user->roles()->where('slug', 'super-admin')->exists();
    }

    public function manage(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::MANAGE_PERMISSION);
    }

    /** The tier page may be seen by anyone who can see rewards or change tiers. */
    public function viewTiers(User $user): bool
    {
        return $user->is_active
            && ($user->hasPermission(self::VIEW_PERMISSION)
                || $user->hasPermission(self::MANAGE_PERMISSION)
                || $user->hasPermission(self::SETTINGS_PERMISSION));
    }

    public function manageTiers(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::SETTINGS_PERMISSION);
    }
}
