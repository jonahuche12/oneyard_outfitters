<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Support\Stores\StoreCreditCapCalculator;
use App\Support\WhatsAppNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubmitStoreCreditOffer
{
    private const UNAVAILABLE = 'This offer is no longer available. Please contact the store.';

    public function execute(string $rawToken, array $data, ?string $ip): StoreCreditOffer
    {
        $validated = Validator::make($data, [
            'person_name' => ['required', 'string', 'max:150'],
            'person_phone' => ['required', 'string', 'max:30'],
            'person_address' => ['required', 'string', 'min:10', 'max:500'],
            'bank_code' => ['required', 'string', Rule::in(array_keys(config('banks')))],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'regex:/^\d{10}$/'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'You must accept the terms to continue.',
            'account_number.regex' => 'The account number must be exactly 10 digits.',
        ])->validate();

        if (strlen($rawToken) !== 48) {
            throw ValidationException::withMessages(['offer' => self::UNAVAILABLE]);
        }

        $hash = CreateStoreCreditOffer::hash($rawToken);

        $candidate = StoreCreditOffer::query()->where('token_hash', $hash)->first();

        if (! $candidate) {
            throw ValidationException::withMessages(['offer' => self::UNAVAILABLE]);
        }

        return DB::transaction(function () use ($candidate, $hash, $validated, $ip): StoreCreditOffer {
            // Same lock order as offer creation and sales: store first, then the offer.
            $store = Store::query()->lockForUpdate()->findOrFail($candidate->store_id);
            $offer = StoreCreditOffer::query()->lockForUpdate()->findOrFail($candidate->id);

            if (
                $offer->token_hash !== $hash
                || $offer->status !== StoreCreditOffer::STATUS_AWAITING_PERSON
                || $offer->token_expires_at === null
                || $offer->token_expires_at->isPast()
                || ! $store->is_active
            ) {
                throw ValidationException::withMessages(['offer' => self::UNAVAILABLE]);
            }

            $phone = WhatsAppNumber::normalize($validated['person_phone']);

            if ($phone === null) {
                throw ValidationException::withMessages([
                    'person_phone' => 'Enter a valid phone number.',
                ]);
            }

            $credit = app(StoreCreditCapCalculator::class);

            if (bccomp((string) $offer->amount, $credit->capRoom($store, $offer->id), 2) > 0) {
                throw ValidationException::withMessages([
                    'offer' => 'We cannot process this offer right now. Please contact the store.',
                ]);
            }

            if (bccomp((string) $offer->amount, $credit->personRoom($phone, $offer->id), 2) > 0) {
                throw ValidationException::withMessages([
                    'offer' => 'Your total credit would exceed the limit allowed per person. Please contact the store.',
                ]);
            }

            $phoneChanged = $phone !== $offer->phone_normalized;
            $termsVersion = (string) config('stores.credit_terms_version');

            $offer->forceFill([
                'person_name' => trim($validated['person_name']),
                'person_phone' => trim($validated['person_phone']),
                'phone_normalized' => $phone,
                'person_address' => trim($validated['person_address']),
                'bank_code' => $validated['bank_code'],
                'account_name' => trim($validated['account_name']),
                'account_number' => $validated['account_number'],
                'account_last_four' => substr($validated['account_number'], -4),
                'status' => StoreCreditOffer::STATUS_SUBMITTED,
                'consent_terms_version' => $termsVersion,
                'consented_at' => now(),
                'consent_ip' => $ip,
                'submitted_at' => now(),
            ])->save();

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $offer->id,
                'actor_id' => null,
                'event_type' => 'submitted',
                'details' => [
                    'ip' => $ip,
                    'terms_version' => $termsVersion,
                    'phone_changed' => $phoneChanged,
                ],
            ]);

            return $offer;
        });
    }
}
