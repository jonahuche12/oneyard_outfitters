<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Replaces a user's roles and keeps the arbitrage partner profile in step.
 *
 * Gaining the arbitrage-partner role creates the profile (or reopens a closed
 * one). Losing it closes the profile, but only when no principal and no
 * pending deposit remain. Nobody may change the role on their own account, and
 * changing it needs arbitrage.partners.manage. Role changes that do not touch
 * arbitrage-partner are a plain sync.
 */
class SyncArbitragePartnerRole
{
    public const ROLE_SLUG = 'arbitrage-partner';
    public const PERMISSION = 'arbitrage.partners.manage';

    public function execute(User $actor, User $user, array $roleIds): void
    {
        $roleIds = array_values(array_unique(array_map('intval', $roleIds)));
        $role = Role::query()->where('slug', self::ROLE_SLUG)->first();

        if (! $role) {
            $user->roles()->sync($roleIds);

            return;
        }

        DB::transaction(function () use ($actor, $user, $roleIds, $role) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $had = $user->roles()->where('roles.id', $role->id)->exists();
            $will = in_array($role->id, $roleIds, true);

            if ($had === $will) {
                $user->roles()->sync($roleIds);

                return;
            }

            if ($actor->id === $user->id) {
                throw ValidationException::withMessages([
                    'roles' => 'You cannot change your own arbitrage partner access.',
                ]);
            }

            if (! $actor->is_active || ! $actor->hasPermission(self::PERMISSION)) {
                throw new AuthorizationException('You are not authorized to change arbitrage partner access.');
            }

            if ($will) {
                $user->roles()->sync($roleIds);
                $this->enrol($actor, $user);

                return;
            }

            $this->assertCanLeave($user);
            $user->roles()->sync($roleIds);

            ArbitragePartner::query()
                ->where('user_id', $user->id)
                ->update(['status' => ArbitragePartner::STATUS_CLOSED]);
        });
    }

    private function enrol(User $actor, User $user): void
    {
        $partner = ArbitragePartner::query()->where('user_id', $user->id)->lockForUpdate()->first();

        if (! $partner) {
            ArbitragePartner::query()->create([
                'user_id' => $user->id,
                'status' => ArbitragePartner::STATUS_ACTIVE,
                'created_by' => $actor->id,
            ]);

            return;
        }

        if ($partner->status === ArbitragePartner::STATUS_CLOSED) {
            $partner->update(['status' => ArbitragePartner::STATUS_ACTIVE]);
        }
    }

    private function assertCanLeave(User $user): void
    {
        $principal = '0.00';

        foreach (ArbitragePrincipalEntry::query()->where('user_id', $user->id)->pluck('amount') as $amount) {
            $principal = bcadd($principal, (string) $amount, 2);
        }

        if (bccomp($principal, '0', 2) > 0) {
            throw ValidationException::withMessages([
                'roles' => 'This partner still has NGN '.number_format((float) $principal, 2)
                    .' invested. The arbitrage partner role cannot be removed until the principal is paid out.',
            ]);
        }

        $pending = ArbitrageDeposit::query()
            ->where('user_id', $user->id)
            ->where('status', ArbitrageDeposit::STATUS_PENDING)
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'roles' => 'This partner has a deposit waiting for confirmation. Resolve it before removing the arbitrage partner role.',
            ]);
        }
    }
}
