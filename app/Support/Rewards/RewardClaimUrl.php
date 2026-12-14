<?php

namespace App\Support\Rewards;

class RewardClaimUrl
{
    /** Link carrying the raw token. The claim page and route arrive in Phase 8. */
    public static function for(string $rawToken): string
    {
        return url('/rewards/claim/'.$rawToken);
    }
}
