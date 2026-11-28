<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\StoreCreditRepayment;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordStoreCreditRepayment
{
    public const METHODS = ['cash', 'bank'];

    /**
     * @return array{repayment: StoreCreditRepayment, offer: StoreCreditOffer}
     */
    public function execute(User $actor, StoreCreditOffer $offer, array $data): array
    {
        $validated = Validator::make($data, [
            'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'method' => ['required', 'string', Rule::in(self::METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $amount = bcadd((string) $validated['amount'], '0', 2);

        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'The repayment must be greater than zero.']);
        }

        return DB::transaction(function () use ($actor, $offer, $validated, $amount): array {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            // Store, then offer, then the open business day. Nothing else takes an offer lock
            // before a day lock, so this order cannot deadlock with sales or expenses.
            $store = Store::query()->lockForUpdate()->findOrFail($offer->store_id);
            $locked = StoreCreditOffer::query()->with('store')->lockForUpdate()->findOrFail($offer->id);

            // Policy: dispatched offer, active member of an active store.
            Gate::forUser($lockedActor)->authorize('recordRepayment', $locked);

            $day = StoreBusinessDay::openRecordOrFail(
                $store,
                'Record opening balances before recording a repayment. Repayments cannot be recorded after the business day is closed.'
            );

            $outstanding = $locked->outstandingAmount();

            if (bccomp($amount, $outstanding, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The repayment exceeds the outstanding balance of ₦'.number_format((float) $outstanding, 2).'.',
                ]);
            }

            $repayment = StoreCreditRepayment::query()->create([
                'store_credit_offer_id' => $locked->id,
                'store_id' => $store->id,
                'store_daily_cash_record_id' => $day->id,
                'amount' => $amount,
                'method' => $validated['method'],
                'reference' => isset($validated['reference']) ? trim($validated['reference']) : null,
                'note' => isset($validated['note']) ? trim($validated['note']) : null,
                'recorded_by' => $lockedActor->id,
                'paid_at' => now(),
            ]);

            $remaining = bcsub($outstanding, $amount, 2);

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'repayment',
                'details' => [
                    'amount' => $amount,
                    'method' => $validated['method'],
                    'outstanding_after' => $remaining,
                ],
            ]);

            if (bccomp($remaining, '0', 2) === 0) {
                $locked->forceFill([
                    'status' => StoreCreditOffer::STATUS_SETTLED,
                    'settled_at' => now(),
                ])->save();

                StoreCreditEvent::query()->create([
                    'store_credit_offer_id' => $locked->id,
                    'actor_id' => $lockedActor->id,
                    'event_type' => 'settled',
                    'details' => ['repayments' => $locked->repayments()->count()],
                ]);
            }

            return ['repayment' => $repayment, 'offer' => $locked];
        });
    }
}
