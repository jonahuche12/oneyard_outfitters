<?php

namespace App\Support\Rewards;

use App\Models\RewardSetting;
use Illuminate\Database\QueryException;

/**
 * The single answer to "is the rewards feature on?".
 * A value saved in the app wins; REWARDS_ENABLED in .env is only the default.
 */
class RewardsFeature
{
    public const SETTING = 'enabled';

    public static function enabled(): bool
    {
        try {
            $value = RewardSetting::query()->where('name', self::SETTING)->value('value');
        } catch (QueryException) {
            $value = null; // table not migrated yet: use the .env default
        }

        if ($value === null) {
            return (bool) config('rewards.enabled');
        }

        return $value === '1';
    }
}
