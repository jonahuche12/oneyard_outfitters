<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreCreditCapCalculator;
use App\Support\WhatsAppNumber;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateStoreCreditOffer
{
    public static function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    /**
     * @return array{offer: StoreCreditOffer, token: string} The raw token is returned once and never stored.
     */
    public function execute(User $actor, Store $store, array $data): array
    {
        return DB::transaction(function () use ($actor, $store, $data): array {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            if (! $lockedActor->is_active) {
                throw new AuthorizationException('Inactive users cannot create credit offers.');
            }

            // Same lock RecordStockSale takes, so a sale and an offer cannot both
            // pass the cap check on the same room.
            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);

            if (! $lockedStore->is_active) {
                throw new AuthorizationException('Credit offers cannot be created for an inactive store.');
            }

            $isMember = StoreStaff::query()
                ->active()
                ->where('user_id', $lockedActor->id)
                ->where('store_id', $lockedStore->id)
                ->whereIn('role', [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT])
                ->exists();

            if (! $isMember) {
                throw new AuthorizationException('Only the assigned store coordinator or assistant can create credit offers.');
            }

            // Never send an offer under unreviewed terms in production.
            if (app()->environment('production')) {
                $termsVersion = (string) config('stores.credit_terms_version');

                if (str_starts_with($termsVersion, 'draft') || str_starts_with($termsVersion, 'placeholder')) {
                    throw ValidationException::withMessages([
                        'amount' => 'Credit offers cannot be created until the credit terms have been finalised. Set the terms version first.',
                    ]);
                }
            }

            $validated = Validator::make($data, [
                'person_name' => ['required', 'string', 'max:150'],
                'person_phone' => ['required', 'string', 'max:30'],
                'person_email' => ['required', 'email', 'max:150'],
                'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
                'commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
                'due_date' => ['required', 'date_format:Y-m-d'],
            ])->validate();

            $principal = bcadd((string) $validated['amount'], '0', 2);

            if (bccomp($principal, '0', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'The amount must be greater than zero.']);
            }

            $phone = WhatsAppNumber::normalize($validated['person_phone']);

            if ($phone === null) {
                throw ValidationException::withMessages([
                    'person_phone' => 'Enter a valid phone number for this person.',
                ]);
            }

            $today = Carbon::now(config('stores.timezone'))->toDateString();

            if ($validated['due_date'] <= $today) {
                throw ValidationException::withMessages(['due_date' => 'The due date must be after today.']);
            }

            $percent = bcadd((string) ($validated['commission_percent'] ?? '0'), '0', 2);
            $commission = bcround(bcdiv(bcmul($principal, $percent, 8), '100', 8), 2);
            $repayable = bcadd($principal, $commission, 2);

            $credit = app(StoreCreditCapCalculator::class);

            $storeRoom = $credit->capRoom($lockedStore);
            if (bccomp($principal, $storeRoom, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Store credit limit reached: only '.$this->naira($storeRoom).' of room remains for this store.',
                ]);
            }

            $personRoom = $credit->personRoom($phone);
            if (bccomp($principal, $personRoom, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This person already owes credit; only '.$this->naira($personRoom).' more can be offered to them.',
                ]);
            }

            $rawToken = Str::random(48);

            $offer = StoreCreditOffer::query()->create([
                'store_id' => $lockedStore->id,
                'created_by' => $lockedActor->id,
                'status' => StoreCreditOffer::STATUS_AWAITING_PERSON,
                'amount' => $principal,
                'commission_percent' => $percent,
                'commission_amount' => $commission,
                'repayable_amount' => $repayable,
                'due_date' => $validated['due_date'],
                'person_name' => trim($validated['person_name']),
                'person_phone' => trim($validated['person_phone']),
                'phone_normalized' => $phone,
                'person_email' => Str::lower(trim($validated['person_email'])),
                'token_hash' => self::hash($rawToken),
                'token_expires_at' => now()->addDays((int) config('stores.credit_link_days')),
            ]);

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $offer->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'created',
                'details' => [
                    'amount' => $principal,
                    'commission_percent' => $percent,
                    'commission_amount' => $commission,
                    'repayable_amount' => $repayable,
                    'due_date' => $validated['due_date'],
                ],
            ]);

            return ['offer' => $offer, 'token' => $rawToken];
        });
    }

    private function naira(string $amount): string
    {
        return '₦'.number_format((float) $amount, 2);
    }
}
