<?php

namespace App\Actions\Stock;

use App\Jobs\SendSaleReceiptEmail;
use App\Models\SaleReceiptEvent;
use App\Models\StockSale;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Emails a customer-safe receipt PDF to the customer and, when someone else sends it,
 * a copy to the store coordinator. Independent of the rewards feature.
 * Access to the store is checked by the caller.
 */
class SendSaleReceipt
{
    public const MAX_CUSTOMER_SENDS = 5;

    public const MAX_COORDINATOR_COPIES = 3;

    /** @return array{customer: string, coordinator: ?string} masked recipients */
    public function execute(User $actor, Store $store, StockSale $sale, ?string $email = null): array
    {
        if ((int) $sale->store_id !== (int) $store->id) {
            throw new InvalidArgumentException('The sale does not belong to this store.');
        }

        $typed = trim((string) $email);
        $address = $typed !== '' ? $typed : trim((string) $sale->customer_email);

        Validator::make(['email' => $address], [
            'email' => ['required', 'email:rfc', 'max:190'],
        ], [
            'email.required' => 'Enter an email address to send the receipt to.',
            'email.email' => 'Enter a valid email address.',
        ])->validate();

        $coordinator = $store->coordinatorAssignment()->with('user')->first()?->user;

        $jobs = [];
        $result = ['customer' => SaleReceiptEvent::maskEmail($address), 'coordinator' => null];

        DB::transaction(function () use ($actor, $sale, $address, $coordinator, &$jobs, &$result): void {
            if (StockSale::query()->lockForUpdate()->find($sale->id) === null) {
                throw new InvalidArgumentException('The sale no longer exists.');
            }

            $queued = fn (string $type) => SaleReceiptEvent::query()
                ->where('stock_sale_id', $sale->id)
                ->where('event_type', 'queued')
                ->where('recipient_type', $type)
                ->count();

            if ($queued('customer') >= self::MAX_CUSTOMER_SENDS) {
                throw ValidationException::withMessages([
                    'email' => 'This receipt has already been emailed '.self::MAX_CUSTOMER_SENDS.' times.',
                ]);
            }

            $this->queue($sale->id, 'customer', $address, $actor->id);
            $jobs[] = new SendSaleReceiptEmail($sale->id, 'customer', $address, $actor->id);

            $coordinatorEmail = trim((string) $coordinator?->email);

            if (
                $coordinator !== null
                && $coordinatorEmail !== ''
                && (int) $coordinator->id !== (int) $actor->id
                && strcasecmp($coordinatorEmail, $address) !== 0
                && $queued('coordinator') < self::MAX_COORDINATOR_COPIES
            ) {
                $this->queue($sale->id, 'coordinator', $coordinatorEmail, $actor->id);
                $jobs[] = new SendSaleReceiptEmail($sale->id, 'coordinator', $coordinatorEmail, $actor->id);
                $result['coordinator'] = SaleReceiptEvent::maskEmail($coordinatorEmail);
            }
        });

        foreach ($jobs as $job) {
            dispatch($job);
        }

        return $result;
    }

    private function queue(int $saleId, string $type, string $address, int $actorId): void
    {
        SaleReceiptEvent::query()->create([
            'stock_sale_id' => $saleId,
            'event_type' => 'queued',
            'recipient_type' => $type,
            'recipient_masked' => SaleReceiptEvent::maskEmail($address),
            'actor_id' => $actorId,
            'details' => ['channel' => 'email'],
        ]);
    }
}
