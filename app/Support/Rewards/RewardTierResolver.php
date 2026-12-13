<?php

namespace App\Support\Rewards;

use App\Models\RewardTier;

class RewardTierResolver
{
    /**
     * Reward due for a sale amount, from the active tiers. Read-only.
     *
     * @return array{reward_amount: string, tier_min_amount: string}|null
     */
    public function resolve(string|int|null $amount): ?array
    {
        $tiers = RewardTier::query()
            ->where('is_active', true)
            ->get(['min_amount', 'reward_amount'])
            ->map(fn (RewardTier $tier): array => [
                'min_amount' => (string) $tier->min_amount,
                'reward_amount' => (string) $tier->reward_amount,
            ])
            ->all();

        return self::pick($tiers, $amount, (string) config('rewards.max_reward', '500'));
    }

    /**
     * Pure tier lookup: the highest tier whose lower bound (inclusive) the
     * amount reaches, capped at $cap. Amounts are compared to 2 decimals by
     * truncation, so extra decimals can never lift a sale into a higher tier.
     *
     * @param  array<int, array{min_amount: string, reward_amount: string}>  $tiers
     * @return array{reward_amount: string, tier_min_amount: string}|null
     */
    public static function pick(array $tiers, string|int|null $amount, string $cap): ?array
    {
        $value = trim((string) $amount);

        if (! preg_match('/^\d{1,13}(?:\.\d+)?$/', $value)) {
            return null;
        }

        if (! preg_match('/^\d{1,13}(?:\.\d+)?$/', $cap)) {
            return null;
        }

        usort(
            $tiers,
            fn (array $a, array $b): int => bccomp($b['min_amount'], $a['min_amount'], 2)
        );

        foreach ($tiers as $tier) {
            if (bccomp($value, $tier['min_amount'], 2) < 0) {
                continue;
            }

            $reward = bcadd($tier['reward_amount'], '0', 2);

            if (bccomp($reward, '0', 2) <= 0) {
                return null;
            }

            if (bccomp($reward, $cap, 2) > 0) {
                $reward = bcadd($cap, '0', 2);
            }

            return [
                'reward_amount' => $reward,
                'tier_min_amount' => bcadd($tier['min_amount'], '0', 2),
            ];
        }

        return null;
    }
}
