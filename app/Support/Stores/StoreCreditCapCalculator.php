<?php

namespace App\Support\Stores;

use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StockSale;

/**
 * Read-only credit arithmetic. Callers must hold the store row lock
 * (as RecordStockSale does) when the result is used to allow a write.
 *
 * Cap used = unpaid sale balances + outstanding principal of cash credit.
 */
class StoreCreditCapCalculator
{
    public function cap(): string
    {
        return $this->money(config('stores.credit_cap'));
    }

    public function personLimit(): string
    {
        return $this->money(config('stores.credit_person_limit'));
    }

    /** Sum of (sale total - payments), tips excluded, only sales still owing. */
    public function unpaidSaleBalances(Store|int $store): string
    {
        $storeId = $store instanceof Store ? $store->id : $store;

        $sales = StockSale::query()
            ->where('store_id', $storeId)
            ->whereRaw(
                'total_amount > COALESCE((SELECT SUM(amount) FROM stock_sale_payments '
                .'WHERE stock_sale_payments.stock_sale_id = stock_sales.id), 0) + COALESCE((SELECT SUM(balance_applied) FROM stock_sale_returns WHERE stock_sale_returns.stock_sale_id = stock_sales.id), 0)'
            )
            ->withSum('payments', 'amount')
            ->get();

        $total = '0.00';
        foreach ($sales as $sale) {
            $paid = bcadd($this->money($sale->payments_sum_amount ?? 0), $this->money(StoreSaleBalance::applied($sale->id)), 2);
            $total = bcadd($total, bcsub($this->money($sale->total_amount), $paid, 2), 2);
        }

        return $total;
    }

    /**
     * Principal this offer holds against the cap.
     * Not yet dispatched: the full principal. Dispatched: the outstanding share,
     * released in proportion to repayments (outstanding x amount / repayable).
     */
    public function offerPrincipalInCap(StoreCreditOffer $offer): string
    {
        if (! in_array($offer->status, StoreCreditOffer::CAP_STATUSES, true)) {
            return '0.00';
        }

        if ($offer->status !== StoreCreditOffer::STATUS_DISPATCHED) {
            return $this->money($offer->amount);
        }

        $repayable = $this->money($offer->repayable_amount);
        if (bccomp($repayable, '0', 2) <= 0) {
            return '0.00';
        }

        return bcround(
            bcdiv(bcmul($offer->outstandingAmount(), $this->money($offer->amount), 8), $repayable, 8),
            2
        );
    }

    public function creditOfferPrincipal(Store|int $store, ?int $exceptOfferId = null): string
    {
        $storeId = $store instanceof Store ? $store->id : $store;

        $offers = StoreCreditOffer::query()
            ->where('store_id', $storeId)
            ->whereIn('status', StoreCreditOffer::CAP_STATUSES)
            ->when($exceptOfferId, fn ($q) => $q->whereKeyNot($exceptOfferId))
            ->get();

        $total = '0.00';
        foreach ($offers as $offer) {
            $total = bcadd($total, $this->offerPrincipalInCap($offer), 2);
        }

        return $total;
    }

    public function capUsed(Store|int $store, ?int $exceptOfferId = null): string
    {
        return bcadd(
            $this->unpaidSaleBalances($store),
            $this->creditOfferPrincipal($store, $exceptOfferId),
            2
        );
    }

    public function capRoom(Store|int $store, ?int $exceptOfferId = null): string
    {
        $room = bcsub($this->cap(), $this->capUsed($store, $exceptOfferId), 2);

        return bccomp($room, '0', 2) < 0 ? '0.00' : $room;
    }

    /** A sale's unpaid balance may be created only if it fits the room. Zero always fits. */
    public function saleBalanceFits(Store|int $store, string $unpaidBalance): bool
    {
        if (bccomp($unpaidBalance, '0', 2) <= 0) {
            return true;
        }

        return bccomp($unpaidBalance, $this->capRoom($store), 2) <= 0;
    }

    /** Outstanding cash-credit principal for one person, matched by phone across all stores. */
    public function personOutstanding(string $phoneNormalized, ?int $exceptOfferId = null): string
    {
        $offers = StoreCreditOffer::query()
            ->where('phone_normalized', $phoneNormalized)
            ->whereIn('status', StoreCreditOffer::CAP_STATUSES)
            ->when($exceptOfferId, fn ($q) => $q->whereKeyNot($exceptOfferId))
            ->get();

        $total = '0.00';
        foreach ($offers as $offer) {
            $total = bcadd($total, $this->offerPrincipalInCap($offer), 2);
        }

        return $total;
    }

    public function personRoom(string $phoneNormalized, ?int $exceptOfferId = null): string
    {
        $room = bcsub($this->personLimit(), $this->personOutstanding($phoneNormalized, $exceptOfferId), 2);

        return bccomp($room, '0', 2) < 0 ? '0.00' : $room;
    }

    /** A new or approving cash offer must fit both the store cap and the person limit. */
    public function offerFits(
        Store|int $store,
        string $principal,
        string $phoneNormalized,
        ?int $exceptOfferId = null
    ): bool {
        return bccomp($principal, $this->capRoom($store, $exceptOfferId), 2) <= 0
            && bccomp($principal, $this->personRoom($phoneNormalized, $exceptOfferId), 2) <= 0;
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
