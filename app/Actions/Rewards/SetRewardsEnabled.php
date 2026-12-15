<?php

namespace App\Actions\Rewards;

use App\Models\RewardSetting;
use App\Models\RewardSettingAudit;
use App\Models\User;
use App\Support\Rewards\RewardsFeature;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Turns the rewards feature on or off from the app. Super admin only; every change is audited. */
class SetRewardsEnabled
{
    public function execute(User $actor, bool $enabled, string $reason): void
    {
        $actor = User::query()->find($actor->id);

        if (! $actor || ! $actor->is_active || ! $actor->roles()->where('slug', 'super-admin')->exists()) {
            throw new AuthorizationException('Only a super admin can switch rewards on or off.');
        }

        $data = Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ])->validate();

        DB::transaction(function () use ($actor, $enabled, $data): void {
            // Serialise concurrent changes on the saved row, if there is one yet.
            RewardSetting::query()->where('name', RewardsFeature::SETTING)->lockForUpdate()->first();

            $before = RewardsFeature::enabled();

            if ($before === $enabled) {
                throw ValidationException::withMessages([
                    'enabled' => $enabled ? 'Rewards are already on.' : 'Rewards are already off.',
                ]);
            }

            RewardSetting::query()->updateOrCreate(
                ['name' => RewardsFeature::SETTING],
                ['value' => $enabled ? '1' : '0', 'updated_by' => $actor->id]
            );

            RewardSettingAudit::query()->create([
                'name' => RewardsFeature::SETTING,
                'old_value' => $before ? '1' : '0',
                'new_value' => $enabled ? '1' : '0',
                'reason' => trim($data['reason']),
                'actor_id' => $actor->id,
            ]);
        });
    }
}
