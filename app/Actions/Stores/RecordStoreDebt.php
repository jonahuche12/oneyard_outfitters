<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreDebtEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordStoreDebt
{
    public function execute(User $actor, Store $store, array $data): StoreDebt
    {
        $validated = Validator::make($data, [
            'creditor_name' => ['required', 'string', 'max:150'],
            'creditor_phone' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:2000'],
            'bank_code' => ['nullable', 'required_with:account_number', 'string', Rule::in(array_keys(config('banks')))],
            'account_name' => ['nullable', 'required_with:account_number', 'string', 'max:150'],
            'account_number' => ['nullable', 'regex:/^\d{10}$/'],
        ], [
            'account_number.regex' => 'The account number must be exactly 10 digits.',
        ])->validate();

        $amount = bcadd((string) $validated['amount'], '0', 2);

        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'The amount owed must be greater than zero.']);
        }

        if (! empty($validated['due_date']) && $validated['due_date'] < Carbon::now(config('stores.timezone'))->toDateString()) {
            throw ValidationException::withMessages(['due_date' => 'The due date cannot be in the past.']);
        }

        return DB::transaction(function () use ($actor, $store, $validated, $amount): StoreDebt {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);

            // Policy: the active coordinator of an active store.
            Gate::forUser($lockedActor)->authorize('create', [StoreDebt::class, $lockedStore]);

            $number = $validated['account_number'] ?? null;

            $debt = StoreDebt::query()->create([
                'store_id' => $lockedStore->id,
                'created_by' => $lockedActor->id,
                'status' => StoreDebt::STATUS_OPEN,
                'creditor_name' => trim($validated['creditor_name']),
                'creditor_phone' => trim($validated['creditor_phone']),
                'bank_code' => $validated['bank_code'] ?? null,
                'account_name' => isset($validated['account_name']) ? trim($validated['account_name']) : null,
                'account_number' => $number,
                'account_last_four' => $number ? substr($number, -4) : null,
                'amount' => $amount,
                'due_date' => $validated['due_date'] ?? null,
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
            ]);

            StoreDebtEvent::query()->create([
                'store_debt_id' => $debt->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'recorded',
                'details' => ['amount' => $amount, 'due_date' => $validated['due_date'] ?? null],
            ]);

            return $debt;
        });
    }
}
