<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Starts a Paystack deposit for the partner's own account. The deposit is
 * created as awaiting_payment (invisible to the finance queue) and counts
 * nothing until the payment is verified server-side.
 */
class InitializeArbitragePaystackDeposit
{
    public function execute(User $actor, array $data): ArbitrageDeposit
    {
        Gate::forUser($actor)->authorize('submitOwn', ArbitrageDeposit::class);

        $validated = Validator::make($data, [
            'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
        ], [
            'amount.regex' => 'Enter a valid amount with at most two decimals.',
        ])->validate();

        $amount = bcadd((string) $validated['amount'], '0', 2);
        $minimum = number_format((float) config('arbitrage.deposit_minimum', 10000), 2, '.', '');

        if (bccomp($amount, $minimum, 2) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'The minimum deposit is NGN '.number_format((float) $minimum, 2).'.',
            ]);
        }

        $deposit = DB::transaction(function () use ($actor, $amount) {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            $profile = ArbitragePartner::query()->where('user_id', $actor->id)->lockForUpdate()->first();

            if (! $user->is_active || ! $profile || $profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['partner' => 'This account is not an active arbitrage partner.']);
            }

            if ($profile->terms_accepted_at === null
                || $profile->terms_version !== (string) config('arbitrage.terms_version')) {
                throw ValidationException::withMessages([
                    'terms' => 'Accept the current partnership terms before making a deposit.',
                ]);
            }

            \App\Support\Arbitrage\ArbitrageKycGate::ensure($actor);

            $reusable = ArbitrageDeposit::query()
                ->where('user_id', $actor->id)
                ->where('method', ArbitrageDeposit::METHOD_PAYSTACK)
                ->where('status', ArbitrageDeposit::STATUS_AWAITING_PAYMENT)
                ->where('amount', $amount)
                ->whereNotNull('authorization_url')
                ->latest('id')
                ->first();

            if ($reusable) {
                return $reusable;
            }

            $limit = max(1, (int) config('arbitrage.deposit_max_pending', 3));
            $open = ArbitrageDeposit::query()
                ->where('user_id', $actor->id)
                ->whereIn('status', [ArbitrageDeposit::STATUS_PENDING, ArbitrageDeposit::STATUS_AWAITING_PAYMENT])
                ->count();

            if ($open >= $limit) {
                throw ValidationException::withMessages([
                    'amount' => 'There are already '.$limit.' deposits open. Finish or wait for them first.',
                ]);
            }

            return ArbitrageDeposit::query()->create([
                'user_id' => $actor->id,
                'amount' => $amount,
                'method' => ArbitrageDeposit::METHOD_PAYSTACK,
                'reference' => 'OY-ARB-'.Str::upper(Str::random(24)),
                'status' => ArbitrageDeposit::STATUS_AWAITING_PAYMENT,
                'submitted_by' => $actor->id,
            ]);
        });

        if ($deposit->authorization_url) {
            return $deposit;
        }

        try {
            $response = Http::withToken(config('services.paystack.secret_key'))
                ->acceptJson()
                ->post(rtrim(config('services.paystack.base_url'), '/').'/transaction/initialize', [
                    'email' => $actor->email,
                    'amount' => (int) bcmul($amount, '100', 0),
                    'currency' => 'NGN',
                    'reference' => $deposit->reference,
                    'callback_url' => route('arbitrage.paystack.callback'),
                    'metadata' => ['arbitrage_deposit_id' => $deposit->id],
                ]);
        } catch (Throwable $e) {
            report($e);
            $deposit->update(['status' => ArbitrageDeposit::STATUS_FAILED, 'gateway_message' => 'Could not reach Paystack.']);

            throw ValidationException::withMessages(['amount' => 'Paystack could not be reached. Please try again.']);
        }

        if ($response->failed() || ! $response->json('status') || ! $response->json('data.authorization_url')) {
            $deposit->update([
                'status' => ArbitrageDeposit::STATUS_FAILED,
                'gateway_message' => Str::limit((string) $response->json('message', 'Paystack refused the request.'), 250, ''),
            ]);

            throw ValidationException::withMessages(['amount' => 'Paystack could not start this payment. Please try again.']);
        }

        $deposit->update([
            'access_code' => $response->json('data.access_code'),
            'authorization_url' => $response->json('data.authorization_url'),
        ]);

        return $deposit->fresh();
    }
}
