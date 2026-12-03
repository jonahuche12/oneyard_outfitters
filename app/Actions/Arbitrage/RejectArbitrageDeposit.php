<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** Rejects a pending deposit with a reason. The proof is kept for the record. */
class RejectArbitrageDeposit
{
    public function execute(User $actor, ArbitrageDeposit $deposit, string $reason): ArbitrageDeposit
    {
        $validated = Validator::make(['reason' => trim($reason)], [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Give a reason for rejecting this deposit.',
            'reason.min' => 'The reason must be at least 10 characters.',
            'reason.max' => 'The reason may not be longer than 500 characters.',
        ])->validate();

        return DB::transaction(function () use ($actor, $deposit, $validated) {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $locked = ArbitrageDeposit::query()->lockForUpdate()->findOrFail($deposit->id);

            Gate::forUser($lockedActor)->authorize('reject', $locked);

            $locked->forceFill([
                'status' => ArbitrageDeposit::STATUS_REJECTED,
                'reviewed_by' => $lockedActor->id,
                'reviewed_at' => now(),
                'reject_reason' => $validated['reason'],
            ])->save();

            $rejected = $locked->fresh();

            DB::afterCommit(fn () => \App\Support\Arbitrage\ArbitrageNotifier::depositReviewed($rejected->id));

            return $rejected;
        });
    }
}
