<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageProspect;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class RejectArbitrageProspect
{
    public function execute(User $actor, ArbitrageProspect $prospect, ?string $reason): ArbitrageProspect
    {
        $reason = trim((string) $reason);

        Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Give a reason for rejecting this request.',
            'reason.min' => 'The reason must be at least 10 characters.',
        ])->validate();

        return DB::transaction(function () use ($actor, $prospect, $reason) {
            $locked = ArbitrageProspect::query()->whereKey($prospect->id)->lockForUpdate()->firstOrFail();

            Gate::forUser($actor)->authorize('reject', $locked);

            $locked->update([
                'status' => ArbitrageProspect::STATUS_REJECTED,
                'reject_reason' => $reason,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}
