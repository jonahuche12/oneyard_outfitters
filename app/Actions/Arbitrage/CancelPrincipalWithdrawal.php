<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitragePrincipalWithdrawal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CancelPrincipalWithdrawal
{
    public function execute(User $user, ArbitragePrincipalWithdrawal $withdrawal, ?string $reason = null): ArbitragePrincipalWithdrawal
    {
        return DB::transaction(function () use ($user, $withdrawal, $reason) {
            User::query()->whereKey($withdrawal->user_id)->lockForUpdate()->firstOrFail();
            $row = ArbitragePrincipalWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

            Gate::forUser($user)->authorize('cancel', $row);

            if ($reason !== null && mb_strlen($reason) > 500) {
                throw ValidationException::withMessages(['reason' => 'The reason may not be longer than 500 characters.']);
            }

            $row->update([
                'status' => ArbitragePrincipalWithdrawal::STATUS_CANCELLED,
                'is_open_slot' => null,
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            ]);

            return $row;
        });
    }
}
