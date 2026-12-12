<?php

namespace App\Support\Stores;

use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only cash position, daily reconciliation and remittance status.
 *
 * Reconciliation is on the total (cash + bank): the counted closing balance is
 * compared with opening + collections + credit repayments + funds confirmed after
 * opening - expenses.
 * Movement between cash and bank (deposits, withdrawals) is shown separately
 * because it is not recorded anywhere. Remittances happen after close and are
 * tracked against the counted closing balance, not inside the day.
 */
class StoreCashMetrics
{
    private string $tz;

    public function __construct(
        private readonly Store $store,
        private readonly string $from,
        private readonly string $to,
    ) {
        $this->tz = StoreDashboardMetrics::timezone();
    }

    private static function bucket(?string $method): string
    {
        return $method === 'cash' ? 'cash' : 'bank';
    }

    private static function day(mixed $value): string
    {
        return substr((string) $value, 0, 10);
    }

    private static function add(string $total, mixed $amount): string
    {
        return bcadd($total, StoreDashboardMetrics::money($amount), 2);
    }

    private function cutover(): ?string
    {
        $value = config('stores.remittance_cutover_date');

        return $value ? self::day($value) : null;
    }

    private function todayLagos(): Carbon
    {
        return Carbon::now($this->tz)->startOfDay();
    }

    /** Per business day in the period: expected vs counted balances. */
    public function reconciliation(): array
    {
        $records = DB::table('store_daily_cash_records')
            ->where('store_id', $this->store->id)
            ->whereDate('business_date', '>=', $this->from)
            ->whereDate('business_date', '<=', $this->to)
            ->orderBy('business_date')
            ->get();

        if ($records->isEmpty()) {
            return [];
        }

        $ids = $records->pluck('id')->all();
        $dates = $records->map(fn ($r) => self::day($r->business_date));

        $fromUtc = Carbon::createFromFormat('Y-m-d', $dates->min(), $this->tz)
            ->startOfDay()->utc()->format('Y-m-d H:i:s');
        $toUtc = Carbon::createFromFormat('Y-m-d', $dates->max(), $this->tz)
            ->endOfDay()->utc()->format('Y-m-d H:i:s');

        $collections = [];
        $payments = DB::table('stock_sale_payments as p')
            ->join('stock_sales as s', 's.id', '=', 'p.stock_sale_id')
            ->where('s.store_id', $this->store->id)
            ->whereBetween('p.paid_at', [$fromUtc, $toUtc])
            ->get(['p.amount', 'p.payment_method', 'p.paid_at']);

        foreach ($payments as $payment) {
            $date = Carbon::parse($payment->paid_at, 'UTC')->setTimezone($this->tz)->toDateString();
            $bucket = self::bucket($payment->payment_method);
            $collections[$date][$bucket] = self::add($collections[$date][$bucket] ?? '0.00', $payment->amount);
        }

        $funds = DB::table('store_fund_assignments')
            ->where('store_id', $this->store->id)
            ->where('status', 'confirmed')
            ->whereIn('store_daily_cash_record_id', $ids)
            ->groupBy('store_daily_cash_record_id')
            ->selectRaw('store_daily_cash_record_id AS rid, SUM(sent_cash) AS cash, SUM(sent_bank) AS bank')
            ->get()
            ->keyBy('rid');

        $expenses = [];
        foreach (DB::table('store_expenses')
            ->where('store_id', $this->store->id)
            ->whereIn('store_daily_cash_record_id', $ids)
            ->get(['store_daily_cash_record_id', 'payment_method', 'amount']) as $expense) {
            $rid = $expense->store_daily_cash_record_id;
            $bucket = self::bucket($expense->payment_method);
            $expenses[$rid][$bucket] = self::add($expenses[$rid][$bucket] ?? '0.00', $expense->amount);
        }

        $saleRefunds = [];
        foreach (DB::table('stock_sale_returns')
            ->where('store_id', $this->store->id)
            ->whereIn('store_daily_cash_record_id', $ids)
            ->where('refunded_amount', '>', 0)
            ->get(['store_daily_cash_record_id', 'refund_method', 'refunded_amount']) as $refund) {
            $rid = $refund->store_daily_cash_record_id;
            $bucket = self::bucket($refund->refund_method);
            $saleRefunds[$rid][$bucket] = self::add($saleRefunds[$rid][$bucket] ?? '0.00', $refund->refunded_amount);
        }

        $creditRepayments = [];
        foreach (DB::table('store_credit_repayments')
            ->where('store_id', $this->store->id)
            ->whereIn('store_daily_cash_record_id', $ids)
            ->get(['store_daily_cash_record_id', 'method', 'amount']) as $repayment) {
            $rid = $repayment->store_daily_cash_record_id;
            $bucket = self::bucket($repayment->method);
            $creditRepayments[$rid][$bucket] = self::add($creditRepayments[$rid][$bucket] ?? '0.00', $repayment->amount);
        }

        $remittances = [];
        foreach (DB::table('store_remittances')
            ->where('store_id', $this->store->id)
            ->whereIn('store_daily_cash_record_id', $ids)
            ->get(['store_daily_cash_record_id', 'status', 'amount_cash', 'amount_bank']) as $remittance) {
            $rid = $remittance->store_daily_cash_record_id;
            $remittances[$rid][$remittance->status] = bcadd(
                $remittances[$rid][$remittance->status] ?? '0.00',
                bcadd(
                    StoreDashboardMetrics::money($remittance->amount_cash),
                    StoreDashboardMetrics::money($remittance->amount_bank),
                    2
                ),
                2
            );
            $remittances[$rid]['rejected_count'] = ($remittances[$rid]['rejected_count'] ?? 0)
                + ($remittance->status === 'rejected' ? 1 : 0);
        }

        $today = $this->todayLagos()->toDateString();
        $rows = [];

        foreach ($records as $record) {
            $date = self::day($record->business_date);
            $rid = $record->id;
            $money = StoreDashboardMetrics::money(...);

            $openingCash = $money($record->opening_cash);
            $openingBank = $money($record->opening_bank);

            $collectedCash = $collections[$date]['cash'] ?? '0.00';
            $collectedBank = $collections[$date]['bank'] ?? '0.00';

            $fundsCash = bcsub($money($funds[$rid]->cash ?? 0), $money($record->assigned_opening_cash ?? 0), 2);
            $fundsBank = bcsub($money($funds[$rid]->bank ?? 0), $money($record->assigned_opening_bank ?? 0), 2);

            $expenseCash = $expenses[$rid]['cash'] ?? '0.00';
            $expenseBank = $expenses[$rid]['bank'] ?? '0.00';

            $creditCash = $creditRepayments[$rid]['cash'] ?? '0.00';
            $creditBank = $creditRepayments[$rid]['bank'] ?? '0.00';

            $refundCash = $saleRefunds[$rid]['cash'] ?? '0.00';
            $refundBank = $saleRefunds[$rid]['bank'] ?? '0.00';

            $expectedCash = bcsub(bcsub(bcadd(bcadd(bcadd($openingCash, $collectedCash, 2), $creditCash, 2), $fundsCash, 2), $expenseCash, 2), $refundCash, 2);
            $expectedBank = bcsub(bcsub(bcadd(bcadd(bcadd($openingBank, $collectedBank, 2), $creditBank, 2), $fundsBank, 2), $expenseBank, 2), $refundBank, 2);
            $expectedTotal = bcadd($expectedCash, $expectedBank, 2);

            $closed = $record->closed_by !== null
                && $record->closing_cash !== null
                && $record->closing_bank !== null;

            $row = [
                'record_id' => $rid,
                'business_date' => $date,
                'status' => $closed ? 'closed' : ($date < $today ? 'unclosed' : 'open'),
                'opening_cash' => $openingCash,
                'opening_bank' => $openingBank,
                'collected_cash' => $collectedCash,
                'collected_bank' => $collectedBank,
                'credit_repayments_cash' => $creditCash,
                'credit_repayments_bank' => $creditBank,
                'sale_refunds_cash' => $refundCash,
                'sale_refunds_bank' => $refundBank,
                'funds_after_opening_cash' => $fundsCash,
                'funds_after_opening_bank' => $fundsBank,
                'expenses_cash' => $expenseCash,
                'expenses_bank' => $expenseBank,
                'expected_cash' => $expectedCash,
                'expected_bank' => $expectedBank,
                'expected_total' => $expectedTotal,
                'counted_cash' => null,
                'counted_bank' => null,
                'counted_total' => null,
                'variance' => null,
                'moved_cash_bank' => null,
                'remitted_confirmed' => $remittances[$rid]['confirmed'] ?? '0.00',
                'remitted_pending' => $remittances[$rid]['pending'] ?? '0.00',
                'remittances_rejected' => $remittances[$rid]['rejected_count'] ?? 0,
            ];

            if ($closed) {
                $countedCash = $money($record->closing_cash);
                $countedBank = $money($record->closing_bank);
                $countedTotal = bcadd($countedCash, $countedBank, 2);

                $row['counted_cash'] = $countedCash;
                $row['counted_bank'] = $countedBank;
                $row['counted_total'] = $countedTotal;
                $row['variance'] = bcsub($countedTotal, $expectedTotal, 2);
                $row['moved_cash_bank'] = bcsub($countedCash, $expectedCash, 2);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * What the store holds and has not yet remitted, from the latest closed day.
     * Independent of the dashboard date filter.
     */
    public function remittanceStatus(): array
    {
        $flagDays = (int) config('stores.remittance_flag_days', 2);
        $cutover = $this->cutover();

        $base = fn () => DB::table('store_daily_cash_records')
            ->where('store_id', $this->store->id)
            ->when($cutover, fn ($q) => $q->whereDate('business_date', '>=', $cutover));

        $latest = $base()
            ->whereNotNull('closed_by')
            ->whereNotNull('closing_cash')
            ->whereNotNull('closing_bank')
            ->orderByDesc('business_date')
            ->first();

        $unclosed = $base()
            ->whereNull('closed_by')
            ->whereDate('business_date', '<', $this->todayLagos()->toDateString())
            ->orderBy('business_date')
            ->pluck('business_date')
            ->map(fn ($d) => self::day($d))
            ->all();

        if (! $latest) {
            return ['latest' => null, 'unclosed_past_days' => $unclosed, 'flag_days' => $flagDays];
        }

        $closing = bcadd(
            StoreDashboardMetrics::money($latest->closing_cash),
            StoreDashboardMetrics::money($latest->closing_bank),
            2
        );

        $confirmed = '0.00';
        $pending = '0.00';
        $rejected = 0;

        foreach (DB::table('store_remittances')
            ->where('store_id', $this->store->id)
            ->where('store_daily_cash_record_id', $latest->id)
            ->get(['status', 'amount_cash', 'amount_bank']) as $remittance) {
            $amount = bcadd(
                StoreDashboardMetrics::money($remittance->amount_cash),
                StoreDashboardMetrics::money($remittance->amount_bank),
                2
            );

            if ($remittance->status === 'confirmed') {
                $confirmed = bcadd($confirmed, $amount, 2);
            } elseif ($remittance->status === 'pending') {
                $pending = bcadd($pending, $amount, 2);
            } else {
                $rejected++;
            }
        }

        $owedUnconfirmed = bcsub($closing, $confirmed, 2);
        if (bccomp($owedUnconfirmed, '0', 2) < 0) {
            $owedUnconfirmed = '0.00';
        }

        $stillToSubmit = bcsub($owedUnconfirmed, $pending, 2);
        if (bccomp($stillToSubmit, '0', 2) < 0) {
            $stillToSubmit = '0.00';
        }

        $date = self::day($latest->business_date);
        $daysSince = (int) floor(abs(
            Carbon::createFromFormat('Y-m-d', $date, $this->tz)->startOfDay()
                ->diffInDays($this->todayLagos())
        ));

        return [
            'latest' => [
                'record_id' => $latest->id,
                'business_date' => $date,
                'closing_cash' => StoreDashboardMetrics::money($latest->closing_cash),
                'closing_bank' => StoreDashboardMetrics::money($latest->closing_bank),
                'closing_total' => $closing,
                'confirmed' => $confirmed,
                'pending' => $pending,
                'rejected_count' => $rejected,
                'owed_unconfirmed' => $owedUnconfirmed,
                'still_to_submit' => $stillToSubmit,
                'days_since_close' => $daysSince,
                'overdue' => bccomp($stillToSubmit, '0', 2) > 0 && $daysSince >= $flagDays,
            ],
            'unclosed_past_days' => $unclosed,
            'flag_days' => $flagDays,
        ];
    }

    /** Funds and remittances recorded in the period, by status. */
    public function movements(): array
    {
        $funds = ['confirmed' => '0.00', 'awaiting_confirmation' => '0.00', 'pending_requests' => '0.00'];

        foreach (DB::table('store_fund_assignments')
            ->where('store_id', $this->store->id)
            ->whereDate('business_date', '>=', $this->from)
            ->whereDate('business_date', '<=', $this->to)
            ->get(['status', 'requested_cash', 'requested_bank', 'sent_cash', 'sent_bank']) as $row) {
            $sent = bcadd(StoreDashboardMetrics::money($row->sent_cash), StoreDashboardMetrics::money($row->sent_bank), 2);
            $requested = bcadd(StoreDashboardMetrics::money($row->requested_cash), StoreDashboardMetrics::money($row->requested_bank), 2);

            if ($row->status === 'confirmed') {
                $funds['confirmed'] = bcadd($funds['confirmed'], $sent, 2);
            } elseif ($row->status === 'sent') {
                $funds['awaiting_confirmation'] = bcadd($funds['awaiting_confirmation'], $sent, 2);
            } elseif (in_array($row->status, ['requested', 'pending_approval', 'approved'], true)) {
                $funds['pending_requests'] = bcadd($funds['pending_requests'], $requested, 2);
            }
        }

        $remitted = ['confirmed' => '0.00', 'pending' => '0.00', 'rejected' => '0.00'];

        foreach (DB::table('store_remittances')
            ->where('store_id', $this->store->id)
            ->whereDate('business_date', '>=', $this->from)
            ->whereDate('business_date', '<=', $this->to)
            ->get(['status', 'amount_cash', 'amount_bank']) as $row) {
            $amount = bcadd(StoreDashboardMetrics::money($row->amount_cash), StoreDashboardMetrics::money($row->amount_bank), 2);
            $remitted[$row->status] = bcadd($remitted[$row->status] ?? '0.00', $amount, 2);
        }

        return ['funds' => $funds, 'remittances' => $remitted];
    }
}
