<?php

namespace App\Actions\Rewards;

use App\Models\RewardTier;
use App\Models\RewardTierAudit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Super-admin changes to the reward tiers. Every change is audited, tiers are
 * never deleted, and existing rewards keep the snapshot they were created with.
 */
class UpdateRewardTier
{
    public const PERMISSION = 'rewards.settings';
    public const MIN_BOUND = 1000;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): RewardTier
    {
        $actor = $this->authorise($actor);
        $in = $this->clean($data, ['min_amount', 'reward_amount', 'reason']);

        $in = Validator::make($in, [
            'min_amount' => ['required', 'regex:/^\d{1,7}$/'],
            'reward_amount' => ['required', 'regex:/^\d{1,6}$/'],
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ], $this->messages())->validate();

        $min = bcadd($in['min_amount'], '0', 2);
        $reward = bcadd($in['reward_amount'], '0', 2);

        if (bccomp($min, (string) self::MIN_BOUND, 2) < 0) {
            throw ValidationException::withMessages([
                'min_amount' => 'The lower bound must be at least '.$this->naira(self::MIN_BOUND).'.',
            ]);
        }

        $this->assertWithinCap($reward);

        return DB::transaction(function () use ($actor, $min, $reward, $in): RewardTier {
            $tiers = RewardTier::query()->orderBy('id')->lockForUpdate()->get();

            foreach ($tiers as $existing) {
                if (bccomp((string) $existing->min_amount, $min, 2) === 0) {
                    throw ValidationException::withMessages([
                        'min_amount' => 'A tier with this lower bound already exists. Edit it instead.',
                    ]);
                }
            }

            $plan = $this->activeRows($tiers);
            $plan[] = ['min' => $min, 'reward' => $reward];
            $this->assertNonDecreasing($plan);

            try {
                $tier = RewardTier::query()->create([
                    'min_amount' => $min,
                    'reward_amount' => $reward,
                    'is_active' => true,
                    'created_by' => $actor->id,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'min_amount' => 'A tier with this lower bound already exists. Edit it instead.',
                ]);
            }

            RewardTierAudit::query()->create([
                'reward_tier_id' => $tier->id,
                'actor_id' => $actor->id,
                'action' => 'created',
                'old_values' => null,
                'new_values' => $this->values($min, $reward, true),
                'reason' => $in['reason'],
            ]);

            return $tier;
        });
    }

    /**
     * Only the reward amount and the active switch can change. The lower bound
     * is fixed; to move a threshold, add a new tier and switch the old one off.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, int $tierId, array $data): RewardTier
    {
        $actor = $this->authorise($actor);
        $in = $this->clean($data, ['reward_amount', 'is_active', 'confirm_none', 'reason']);

        $in = Validator::make($in, [
            'reward_amount' => ['nullable', 'regex:/^\d{1,6}$/'],
            'is_active' => ['nullable', 'in:0,1'],
            'confirm_none' => ['nullable', 'in:0,1'],
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ], $this->messages())->validate();

        return DB::transaction(function () use ($actor, $tierId, $in): RewardTier {
            $tiers = RewardTier::query()->orderBy('id')->lockForUpdate()->get();
            $tier = $tiers->firstWhere('id', $tierId);

            if (! $tier) {
                throw ValidationException::withMessages(['tier' => 'This tier no longer exists.']);
            }

            $oldReward = bcadd((string) $tier->reward_amount, '0', 2);
            $oldActive = (bool) $tier->is_active;

            $newReward = ($in['reward_amount'] ?? '') !== '' ? bcadd($in['reward_amount'], '0', 2) : $oldReward;
            $newActive = ($in['is_active'] ?? '') !== '' ? $in['is_active'] === '1' : $oldActive;

            $rewardChanged = bccomp($newReward, $oldReward, 2) !== 0;
            $activeChanged = $newActive !== $oldActive;

            if (! $rewardChanged && ! $activeChanged) {
                throw ValidationException::withMessages(['tier' => 'Nothing was changed.']);
            }

            if ($rewardChanged) {
                $this->assertWithinCap($newReward);
            }

            $plan = [];
            foreach ($tiers as $row) {
                $isThis = $row->id === $tier->id;
                $active = $isThis ? $newActive : (bool) $row->is_active;

                if ($active) {
                    $plan[] = [
                        'min' => bcadd((string) $row->min_amount, '0', 2),
                        'reward' => $isThis ? $newReward : bcadd((string) $row->reward_amount, '0', 2),
                    ];
                }
            }

            if ($plan === [] && ($in['confirm_none'] ?? '') !== '1') {
                throw ValidationException::withMessages([
                    'is_active' => 'Switching off the last active tier stops all new rewards. Tick the confirmation to continue.',
                ]);
            }

            $this->assertNonDecreasing($plan);

            $tier->update(['reward_amount' => $newReward, 'is_active' => $newActive]);

            $action = $rewardChanged ? 'updated' : ($newActive ? 'activated' : 'deactivated');

            RewardTierAudit::query()->create([
                'reward_tier_id' => $tier->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'old_values' => $this->values((string) $tier->min_amount, $oldReward, $oldActive),
                'new_values' => $this->values((string) $tier->min_amount, $newReward, $newActive),
                'reason' => $in['reason'],
            ]);

            return $tier->fresh();
        });
    }

    private function authorise(User $actor): User
    {
        $fresh = User::query()->find($actor->id);

        if (! $fresh || ! $fresh->is_active || ! $fresh->hasPermission(self::PERMISSION)) {
            throw new AuthorizationException('You cannot change reward tiers.');
        }

        return $fresh;
    }

    private function assertWithinCap(string $reward): void
    {
        if (bccomp($reward, '0', 2) <= 0) {
            throw ValidationException::withMessages(['reward_amount' => 'The reward must be more than '.$this->naira(0).'.']);
        }

        $cap = (string) config('rewards.max_reward', '500');

        if (preg_match('/^\d+(?:\.\d+)?$/', $cap) && bccomp($reward, $cap, 2) > 0) {
            throw ValidationException::withMessages([
                'reward_amount' => 'A reward cannot be more than '.$this->naira($cap).'. That limit is set on the server (REWARDS_MAX_AMOUNT).',
            ]);
        }
    }

    /**
     * @param  array<int, array{min: string, reward: string}>  $rows
     */
    private function assertNonDecreasing(array $rows): void
    {
        usort($rows, fn (array $a, array $b): int => bccomp($a['min'], $b['min'], 2));

        for ($i = 1; $i < count($rows); $i++) {
            if (bccomp($rows[$i]['reward'], $rows[$i - 1]['reward'], 2) < 0) {
                throw ValidationException::withMessages([
                    'reward_amount' => 'The tier from '.$this->naira($rows[$i]['min']).' would pay less ('
                        .$this->naira($rows[$i]['reward']).') than the tier from '
                        .$this->naira($rows[$i - 1]['min']).' ('.$this->naira($rows[$i - 1]['reward']).').',
                ]);
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, RewardTier>  $tiers
     * @return array<int, array{min: string, reward: string}>
     */
    private function activeRows($tiers): array
    {
        $rows = [];

        foreach ($tiers as $tier) {
            if ($tier->is_active) {
                $rows[] = [
                    'min' => bcadd((string) $tier->min_amount, '0', 2),
                    'reward' => bcadd((string) $tier->reward_amount, '0', 2),
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function values(string $min, string $reward, bool $active): array
    {
        return [
            'min_amount' => bcadd($min, '0', 2),
            'reward_amount' => bcadd($reward, '0', 2),
            'is_active' => $active,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $keys
     * @return array<string, string>
     */
    private function clean(array $data, array $keys): array
    {
        $out = [];

        foreach ($keys as $key) {
            $value = $data[$key] ?? null;

            if (is_bool($value)) {
                $out[$key] = $value ? '1' : '0';
            } else {
                $out[$key] = is_scalar($value) ? trim((string) $value) : '';
            }
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'min_amount.regex' => 'Enter the lower bound as a whole number of naira.',
            'reward_amount.regex' => 'Enter the reward as a whole number of naira.',
            'reason.required' => 'Say why you are making this change (at least 10 characters).',
            'reason.min' => 'Say why you are making this change (at least 10 characters).',
            'reason.max' => 'Keep the reason under 300 characters.',
        ];
    }

    private function naira(string|int|float $amount): string
    {
        return '₦'.number_format((float) $amount, 0);
    }
}
