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
