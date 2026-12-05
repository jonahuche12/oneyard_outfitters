<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageNotifier;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifies a Paystack deposit with Paystack itself and, only when status,
 * reference, currency and the amount in kobo all match, confirms it as a
 * system action (reviewed_by and created_by stay null). Safe to call any
 * number of times: only awaiting_payment deposits are processed.
 */
class ConfirmPaystackArbitrageDeposit
{
    public function execute(string $reference): ?ArbitrageDeposit
    {
        $deposit = ArbitrageDeposit::query()
            ->where('reference', $reference)
            ->where('method', ArbitrageDeposit::METHOD_PAYSTACK)
            ->first();

        if (! $deposit) {
            return null;
        }

        if ($deposit->status !== ArbitrageDeposit::STATUS_AWAITING_PAYMENT) {
            return $deposit;
        }

        try {
            $response = Http::withToken(config('services.paystack.secret_key'))
                ->acceptJson()
                ->get(rtrim(config('services.paystack.base_url'), '/').'/transaction/verify/'.rawurlencode($reference));
        } catch (Throwable $e) {
            report($e);

            return $deposit;
        }

        if ($response->failed() || ! $response->json('status')) {
            return $deposit;
        }

        $gatewayStatus = (string) $response->json('data.status');

        if ($gatewayStatus !== 'success') {
            if (in_array($gatewayStatus, ['failed', 'reversed'], true)) {
                $this->markFailed($deposit->id, 'Paystack reported the payment as '.$gatewayStatus.'.');
            }

            return $deposit->fresh();
        }

        $paidKobo = (int) $response->json('data.amount');
        $expectedKobo = (int) bcmul((string) $deposit->amount, '100', 0);
        $matches = $response->json('data.reference') === $reference
            && $response->json('data.currency') === 'NGN'
            && $paidKobo === $expectedKobo;
        $gatewayId = $response->json('data.id');

        $result = DB::transaction(function () use ($deposit, $matches, $gatewayId) {
            $locked = ArbitrageDeposit::query()->lockForUpdate()->findOrFail($deposit->id);

            if ($locked->status !== ArbitrageDeposit::STATUS_AWAITING_PAYMENT) {
                return $locked;
            }

            if (! $matches) {
                report(new \RuntimeException('Paystack arbitrage deposit '.$locked->id.' paid but did not match; manual review needed.'));

                $locked->forceFill([
                    'status' => ArbitrageDeposit::STATUS_FAILED,
                    'gateway_message' => 'Paid amount, currency or reference did not match. Needs manual review.',
                    'gateway_transaction_id' => $gatewayId ? (string) $gatewayId : null,
                ])->save();

                return $locked;
            }

            $partner = User::query()->lockForUpdate()->find($locked->user_id);
            $profile = ArbitragePartner::query()->where('user_id', $locked->user_id)->lockForUpdate()->first();

            if (! $partner || ! $partner->is_active || ! $profile || $profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                // Money arrived but cannot become principal: hand to finance.
                $locked->forceFill([
                    'status' => ArbitrageDeposit::STATUS_PENDING,
                    'paid_at' => now(),
                    'gateway_transaction_id' => $gatewayId ? (string) $gatewayId : null,
                    'gateway_message' => 'Paid through Paystack but the partner is not active. Finance must review (likely refund).',
                ])->save();

                return $locked;
            }

            $effectiveAfter = StoreBusinessDay::today();

            $locked->forceFill([
                'status' => ArbitrageDeposit::STATUS_CONFIRMED,
                'reviewed_by' => null,
                'reviewed_at' => now(),
                'effective_after' => $effectiveAfter,
                'paid_at' => now(),
                'gateway_transaction_id' => $gatewayId ? (string) $gatewayId : null,
                'gateway_message' => null,
            ])->save();

            ArbitragePrincipalEntry::query()->create([
                'user_id' => $locked->user_id,
                'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
                'amount' => $locked->amount,
                'effective_after' => $effectiveAfter,
                'arbitrage_deposit_id' => $locked->id,
                'reason' => 'Deposit #'.$locked->id.' paid through Paystack',
                'created_by' => null,
            ]);

            DB::afterCommit(fn () => ArbitrageNotifier::depositReviewed($locked->id));

            return $locked;
        });

        return $result->fresh();
    }

    private function markFailed(int $id, string $message): void
    {
        ArbitrageDeposit::query()
            ->whereKey($id)
            ->where('status', ArbitrageDeposit::STATUS_AWAITING_PAYMENT)
            ->update(['status' => ArbitrageDeposit::STATUS_FAILED, 'gateway_message' => $message]);
    }
}
