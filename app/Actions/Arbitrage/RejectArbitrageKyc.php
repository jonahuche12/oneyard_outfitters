<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RejectArbitrageKyc
{
    public function execute(User $actor, ArbitrageKycSubmission $submission, string $reason): ArbitrageKycSubmission
    {
        $reason = trim($reason);
        $length = mb_strlen($reason);

        if ($length < 10 || $length > 500) {
            throw ValidationException::withMessages([
                'reason' => 'Give a reason of 10 to 500 characters so the partner knows what to correct.',
            ]);
        }

        return DB::transaction(function () use ($actor, $submission, $reason) {
            $row = ArbitrageKycSubmission::query()->lockForUpdate()->findOrFail($submission->id);

            Gate::forUser($actor)->authorize('reject', $row);

            $row->update([
                'status' => ArbitrageKycSubmission::STATUS_REJECTED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_reason' => $reason,
            ]);

            $fresh = $row->fresh();

            DB::afterCommit(fn () => \App\Support\Arbitrage\ArbitrageNotifier::kycReviewed($row->id));

            return $fresh;
        });
    }
}
