<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreDebtAddition;
use App\Models\StoreDebtEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** More money collected from the same creditor. The original amount never changes. */
class RecordStoreDebtAddition
{
    /** @return array{addition: StoreDebtAddition, debt: StoreDebt} */
    public function execute(User $actor, StoreDebt $debt, array $data): array
    {
        $validated = Validator::make($data, [
            'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ])->validate();

        $amount = bcadd((string) $validated['amount'], '0', 2);

        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'The amount to add must be greater than zero.']);
        }

        return DB::transaction(function () use ($actor, $debt, $validated, $amount): array {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Store::query()->lockForUpdate()->findOrFail($debt->store_id);
            $locked = StoreDebt::query()->with('store')->lockForUpdate()->findOrFail($debt->id);

            // Policy: open debt, active coordinator of an active store.
            Gate::forUser($lockedActor)->authorize('addAmount', $locked);

            $addition = StoreDebtAddition::query()->create([
                'store_debt_id' => $locked->id,
                'store_id' => $locked->store_id,
                'amount' => $amount,
                'reason' => trim($validated['reason']),
                'recorded_by' => $lockedActor->id,
            ]);

            StoreDebtEvent::query()->create([
                'store_debt_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'addition',
                'details' => ['amount' => $amount, 'outstanding_after' => $locked->outstandingAmount()],
            ]);

            return ['addition' => $addition, 'debt' => $locked];
        });
    }
}
