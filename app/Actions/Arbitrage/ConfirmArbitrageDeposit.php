<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Confirms a pending deposit and writes its principal entry. The deposit counts
 * from the first cycle that starts after the Lagos date of confirmation.
 * The policy refuses the owner, the submitter and anything not pending.
 */
class ConfirmArbitrageDeposit
{
    public function execute(User $actor, ArbitrageDeposit $deposit): ArbitrageDeposit
    {
        return DB::transaction(function () use ($actor, $deposit) {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $locked = ArbitrageDeposit::query()->lockForUpdate()->findOrFail($deposit->id);

            Gate::forUser($lockedActor)->authorize('confirm', $locked);

            $profile = ArbitragePartner::query()
                ->where('user_id', $locked->user_id)
                ->lockForUpdate()
                ->first();

            if (! $profile || $profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'partner' => 'This partner is not active, so the deposit cannot be confirmed.',
                ]);
            }

            $effectiveAfter = StoreBusinessDay::today();

            $locked->forceFill([
                'status' => ArbitrageDeposit::STATUS_CONFIRMED,
                'reviewed_by' => $lockedActor->id,
                'reviewed_at' => now(),
                'effective_after' => $effectiveAfter,
            ])->save();

            ArbitragePrincipalEntry::query()->create([
                'user_id' => $locked->user_id,
                'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
                'amount' => $locked->amount,
                'effective_after' => $effectiveAfter,
                'arbitrage_deposit_id' => $locked->id,
                'reason' => 'Deposit #'.$locked->id.' confirmed',
                'created_by' => $lockedActor->id,
            ]);

            $confirmed = $locked->fresh();

            DB::afterCommit(fn () => \App\Support\Arbitrage\ArbitrageNotifier::depositReviewed($confirmed->id));

            return $confirmed;
        });
    }
}
