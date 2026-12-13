<?php

namespace App\Console\Commands;

use App\Models\RewardTier;
use App\Models\RewardTierAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedRewardTiers extends Command
{
    protected $signature = 'rewards:seed-tiers';

    protected $description = 'Create the default customer reward tiers. Existing tiers are never changed.';

    /** @var array<int, int> lower bound (inclusive) => reward amount, in naira */
    public const DEFAULTS = [
        10000 => 200,
        20000 => 300,
        30000 => 400,
        40000 => 400,
        50000 => 500,
    ];

    public function handle(): int
    {
        $created = 0;
        $kept = 0;

        foreach (self::DEFAULTS as $min => $reward) {
            $minAmount = number_format($min, 2, '.', '');
            $rewardAmount = number_format($reward, 2, '.', '');

            $madeNew = DB::transaction(function () use ($minAmount, $rewardAmount): bool {
                $exists = RewardTier::query()
                    ->where('min_amount', $minAmount)
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    return false;
                }

                $tier = RewardTier::query()->create([
                    'min_amount' => $minAmount,
                    'reward_amount' => $rewardAmount,
                    'is_active' => true,
                ]);

                RewardTierAudit::query()->create([
                    'reward_tier_id' => $tier->id,
                    'actor_id' => null,
                    'action' => 'seeded',
                    'old_values' => null,
                    'new_values' => [
                        'min_amount' => $minAmount,
                        'reward_amount' => $rewardAmount,
                        'is_active' => true,
                    ],
                    'reason' => 'Initial tier seeding.',
                ]);

                return true;
            });

            $madeNew ? $created++ : $kept++;
        }

        $this->info("Reward tiers: {$created} created, {$kept} already present.");

        return self::SUCCESS;
    }
}
