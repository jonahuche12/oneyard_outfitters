<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreDebtEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CancelStoreDebt
{
    public function execute(User $actor, StoreDebt $debt, array $data): StoreDebt
    {
        $validated = Validator::make($data, [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($actor, $debt, $validated): StoreDebt {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Store::query()->lockForUpdate()->findOrFail($debt->store_id);
            $locked = StoreDebt::query()->with('store')->lockForUpdate()->findOrFail($debt->id);

            Gate::forUser($lockedActor)->authorize('cancel', $locked);

            if ($locked->payments()->exists()) {
                throw ValidationException::withMessages([
                    'reason' => 'A debt that has already been paid towards cannot be cancelled.',
                ]);
            }

            $reason = trim($validated['reason']);

            $locked->forceFill([
                'status' => StoreDebt::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            StoreDebtEvent::query()->create([
                'store_debt_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'cancelled',
                'details' => ['reason' => $reason],
            ]);

            return $locked;
        });
    }
}
