<?php

namespace App\Support\Rewards;

use App\Models\CustomerReward;
use Illuminate\Support\Facades\URL;

class RewardStatusUrl
{
    /** Signed link to the customer's claim status page. */
    public static function for(CustomerReward|int $reward): string
    {
        $id = $reward instanceof CustomerReward ? (int) $reward->id : $reward;
        $days = max(1, (int) config('rewards.claim_days', 7));

        return URL::temporarySignedRoute('rewards.claim.status', now()->addDays($days), ['reward' => $id]);
    }
}
