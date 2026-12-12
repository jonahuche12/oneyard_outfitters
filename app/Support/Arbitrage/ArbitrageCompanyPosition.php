<?php

namespace App\Support\Arbitrage;

use App\Models\ArbitragePrincipalEntry;
use App\Models\StoreCreditOffer;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only: what stands behind partner principal and the company's debts.
 *
 *   assets      = stock at cost + sale receivables + credit receivables + counted cash
 *   liabilities = outstanding debts + partner principal
 *   cover ratio = assets / liabilities
 *
 * Stock, receivables and cash are current state ("computed at"), not historical.
 * Only debts and principal respect the as-at date. Writes nothing.
 */
class ArbitrageCompanyPosition
{
    private string $asOf;

    public function __construct(?string $asOf = null)
    {
        $this->asOf = substr($asOf ?? Carbon::now(StoreBusinessDay::timezone())->toDateString(), 0, 10);
    }

    public function calculate(): array
    {
        $stock = $this->stock();
        $sales = $this->saleReceivables();
        $credit = $this->creditReceivables();
        $cash = $this->cash();
        $debts = ArbitrageDebts::asAt($this->asOf);
        $principal = $this->principal();

        $assets = bcadd(bcadd($stock, $sales, 2), bcadd($credit['total'], $cash, 2), 2);
        $liabilities = bcadd($debts['outstanding'], $principal, 2);

        $ratio = bccomp($liabilities, '0', 2) > 0 ? bcdiv($assets, $liabilities, 4) : null;
        $threshold = number_format((float) config('arbitrage.rules.cover_threshold', 1.25), 4, '.', '');

        return [
            'as_of' => $this->asOf,
            'computed_at' => Carbon::now()->toIso8601String(),
            'stock' => $stock,
            'sale_receivables' => $sales,
            'credit_receivables' => $credit['total'],
            'credit_commission' => $credit['commission'],
            'cash' => $cash,
            'debts' => $debts['outstanding'],
            'overdue_debts' => $debts['overdue'],
            'principal' => $principal,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'cover_ratio' => $ratio,
            'threshold' => $threshold,
            // Nothing to cover means nothing is short.
            'meets_threshold' => $ratio === null || bccomp($ratio, $threshold, 4) >= 0,
        ];
    }

    /** Available stock at cost. Quarantine is held in separate columns, so it is excluded. */
    private function stock(): string
    {
        return self::money(DB::table('stock_levels')->sum('inventory_value'));
    }

    /** Unpaid sale balances. Tips are a separate column and never reduce a balance. */
    private function saleReceivables(): string
    {
        $rows = DB::table('stock_sales as s')
            ->leftJoin('stock_sale_payments as p', 'p.stock_sale_id', '=', 's.id')
            ->groupBy('s.id', 's.total_amount')
            ->havingRaw('s.total_amount > COALESCE(SUM(p.amount), 0) + COALESCE((SELECT SUM(r.balance_applied) FROM stock_sale_returns r WHERE r.stock_sale_id = s.id), 0)')
            ->get(['s.id', 's.total_amount', DB::raw('COALESCE(SUM(p.amount), 0) AS paid'), DB::raw('COALESCE((SELECT SUM(r.balance_applied) FROM stock_sale_returns r WHERE r.stock_sale_id = s.id), 0) AS applied')]);

        $total = '0.00';

        foreach ($rows as $row) {
            $left = bcsub(self::money($row->total_amount), bcadd(self::money($row->paid), self::money($row->applied), 2), 2);

            if (bccomp($left, '0', 2) > 0) {
                $total = bcadd($total, $left, 2);
            }
        }

        return $total;
    }

    /**
     * Dispatched cash credit still repayable. The commission part is released in
     * proportion to repayments, and is shown separately for finance.
     *
     * @return array{total: string, commission: string}
     */
    private function creditReceivables(): array
    {
        $offers = DB::table('store_credit_offers')
            ->where('status', StoreCreditOffer::STATUS_DISPATCHED)
            ->get(['id', 'repayable_amount', 'commission_amount']);

        $repaid = $offers->isEmpty()
            ? collect()
            : DB::table('store_credit_repayments')
                ->whereIn('store_credit_offer_id', $offers->pluck('id')->all())
                ->groupBy('store_credit_offer_id')
                ->selectRaw('store_credit_offer_id, SUM(amount) AS total')
                ->pluck('total', 'store_credit_offer_id');

        $total = '0.00';
        $commission = '0.00';

        foreach ($offers as $offer) {
            $repayable = self::money($offer->repayable_amount);
            $left = bcsub($repayable, self::money($repaid[$offer->id] ?? 0), 2);

            if (bccomp($left, '0', 2) <= 0) {
                continue;
            }

            $total = bcadd($total, $left, 2);

            if (bccomp($repayable, '0', 2) > 0) {
                $commission = bcadd(
                    $commission,
                    bcdiv(bcmul(self::money($offer->commission_amount), $left, 6), $repayable, 2),
                    2
                );
            }
        }

        return ['total' => $total, 'commission' => $commission];
    }

    /**
     * Per store: the latest closed day's counted cash and bank, less confirmed
     * remittances dated on or after that day, floored at zero per store.
     * Pending and rejected remittances do not reduce it.
     */
    private function cash(): string
    {
        $records = DB::table('store_daily_cash_records')
            ->whereNotNull('closed_by')
            ->whereNotNull('closing_cash')
            ->whereNotNull('closing_bank')
            ->whereDate('business_date', '<=', $this->asOf)
            ->orderBy('store_id')
            ->orderByDesc('business_date')
            ->get(['store_id', 'business_date', 'closing_cash', 'closing_bank']);

        $seen = [];
        $total = '0.00';

        foreach ($records as $record) {
            if (isset($seen[$record->store_id])) {
                continue;
            }
            $seen[$record->store_id] = true;

            $remitted = '0.00';

            foreach (DB::table('store_remittances')
                ->where('store_id', $record->store_id)
                ->where('status', 'confirmed')
                ->whereDate('business_date', '>=', substr((string) $record->business_date, 0, 10))
                ->get(['amount_cash', 'amount_bank']) as $row) {
                $remitted = bcadd($remitted, bcadd(self::money($row->amount_cash), self::money($row->amount_bank), 2), 2);
            }

            $left = bcsub(
                bcadd(self::money($record->closing_cash), self::money($record->closing_bank), 2),
                $remitted,
                2
            );

            if (bccomp($left, '0', 2) > 0) {
                $total = bcadd($total, $left, 2);
            }
        }

        return $total;
    }

    /** Counted exactly as ArbitrageAllocator does: per-user net, positive nets only. */
    private function principal(): string
    {
        $perUser = [];

        foreach (ArbitragePrincipalEntry::query()
            ->whereDate('effective_after', '<', $this->asOf)
            ->get(['user_id', 'amount']) as $entry) {
            $perUser[$entry->user_id] = bcadd($perUser[$entry->user_id] ?? '0.00', (string) $entry->amount, 2);
        }

        $total = '0.00';

        foreach ($perUser as $net) {
            if (bccomp($net, '0', 2) > 0) {
                $total = bcadd($total, $net, 2);
            }
        }

        return $total;
    }

    private static function money(mixed $value): string
    {
        return bcadd((string) ($value ?? '0'), '0', 2);
    }
}
