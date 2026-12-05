<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\ConfirmPaystackArbitrageDeposit;
use App\Actions\Arbitrage\InitializeArbitragePaystackDeposit;
use App\Models\ArbitrageDeposit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArbitragePaystackController extends Controller
{
    public function start(Request $request, InitializeArbitragePaystackDeposit $action): RedirectResponse
    {
        $deposit = $action->execute($request->user(), ['amount' => $request->input('amount')]);

        return redirect()->away($deposit->authorization_url);
    }

    /** Public on purpose: verification uses the reference, never the session. */
    public function callback(Request $request, ConfirmPaystackArbitrageDeposit $action): RedirectResponse
    {
        $reference = (string) ($request->query('reference') ?: $request->query('trxref'));
        $deposit = $reference !== '' ? $action->execute($reference) : null;
        $back = redirect()->route('arbitrage.partner.show');

        if (! $deposit) {
            return $back->withErrors(['amount' => 'We could not find that payment.']);
        }

        return match ($deposit->status) {
            ArbitrageDeposit::STATUS_CONFIRMED => $back->with('status', 'Payment received. Your deposit is confirmed and counts from the next cycle.'),
            ArbitrageDeposit::STATUS_AWAITING_PAYMENT => $back->with('status', 'Your payment is still being confirmed. It will update automatically once Paystack confirms it.'),
            ArbitrageDeposit::STATUS_PENDING => $back->with('status', 'Payment received. Finance will review this deposit.'),
            default => $back->withErrors(['amount' => 'The payment could not be confirmed.']),
        };
    }

    public function webhook(Request $request, ConfirmPaystackArbitrageDeposit $action): JsonResponse
    {
        $secret = (string) config('services.paystack.secret_key');
        $signature = (string) $request->header('x-paystack-signature');

        if ($secret === '' || $signature === '' || ! hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $reference = (string) $request->input('data.reference');

        if ($request->input('event') === 'charge.success' && str_starts_with($reference, 'OY-ARB-')) {
            // The payload is not trusted: the action re-verifies with Paystack.
            $action->execute($reference);
        }

        return response()->json(['received' => true]);
    }
}
