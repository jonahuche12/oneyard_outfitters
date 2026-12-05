<?php

namespace App\Support\Arbitrage;

use App\Models\StoreDebt;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only: what the stores owe, as at the end of a Lagos day. A debt counts
 * from the day it was recorded; payments count up to that moment; cancelled
 * debts are ignored. A debt is overdue when it has a due date before the day.
 */
class ArbitrageDebts
{
    /** @return array{outstanding: string, overdue: string, open_count: int, overdue_count: int} */
    public static function asAt(string $date): array
    {
        $endUtc = Carbon::createFromFormat('Y-m-d', substr($date, 0, 10), StoreBusinessDay::timezone())
            ->endOfDay()
            ->utc()
            ->format('Y-m-d H:i:s');

        $debts = DB::table('store_debts')
            ->where('status', '!=', StoreDebt::STATUS_CANCELLED)
            ->where('created_at', '<=', $endUtc)
            ->get(['id', 'amount', 'due_date']);

        $paid = $debts->isEmpty()
            ? collect()
            : DB::table('store_debt_payments')
                ->whereIn('store_debt_id', $debts->pluck('id')->all())
                ->where('paid_at', '<=', $endUtc)
                ->groupBy('store_debt_id')
                ->selectRaw('store_debt_id, SUM(amount) AS total')
                ->pluck('total', 'store_debt_id');

        $outstanding = '0.00';
        $overdue = '0.00';
        $openCount = 0;
        $overdueCount = 0;

        foreach ($debts as $debt) {
            $left = bcsub(
                bcadd((string) $debt->amount, '0', 2),
                bcadd((string) ($paid[$debt->id] ?? '0'), '0', 2),
                2
            );

            if (bccomp($left, '0', 2) <= 0) {
                continue;
            }

            $outstanding = bcadd($outstanding, $left, 2);
            $openCount++;

            if ($debt->due_date !== null && substr((string) $debt->due_date, 0, 10) < substr($date, 0, 10)) {
                $overdue = bcadd($overdue, $left, 2);
                $overdueCount++;
            }
        }

        return [
            'outstanding' => $outstanding,
            'overdue' => $overdue,
            'open_count' => $openCount,
            'overdue_count' => $overdueCount,
        ];
    }
}
