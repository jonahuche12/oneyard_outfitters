<?php

namespace App\Support\Arbitrage;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Read-only: the calculation and allocation for a complete cycle. The preview
 * screen and the finalize action both use it, so what finance sees is what is
 * written. Under the revised rules the pool comes from ArbitragePoolRules and the
 * company position is attached for the cover check.
 */
class ArbitrageCyclePlan
{
    /**
     * Shows how running costs affected the pool: what it would have been with no
     * running costs, using the same rate, cap, debts and principal. Additive only.
     */
    private static function withExpenseEffect(array $calculation): array
    {
        $operating = '0.00';

        foreach ($calculation['stores'] as $store) {
            $operating = bcadd($operating, (string) ($store['operating_expenses'] ?? '0.00'), 2);
        }

        $without = bcadd((string) $calculation['total_net_profit'], $operating, 2);

        if (isset($calculation['rules_version'])) {
            $poolWithout = ArbitragePoolRules::calculate(
                $without,
                (string) $calculation['overdue_debts'],
                (string) $calculation['principal_at_start'],
                (int) $calculation['elapsed_days']
            )['pool'];
        } else {
            $poolWithout = bccomp($without, '0', 2) > 0
                ? StoreNetProfit::round(bcmul($without, (string) $calculation['rate'], 6), 2)
                : '0.00';
        }

        $reduction = bcsub($poolWithout, (string) $calculation['pool_amount'], 2);

        $calculation['expense_effect'] = [
            'operating_expenses' => $operating,
            'net_profit_without_expenses' => $without,
            'pool_without_expenses' => $poolWithout,
            'pool_reduction' => bccomp($reduction, '0', 2) > 0 ? $reduction : '0.00',
        ];

        return $calculation;
    }

    /** @return array{rules: bool, calculation: array, allocation: array} */
    public static function build(array $cycle, ?Closure $resolver = null): array
    {
        $calculation = (new ArbitrageProfitAggregator($cycle, $resolver))->calculate();

        if (! ArbitrageRulesVersion::appliesTo($cycle['to'])) {
            $calculation = self::withExpenseEffect($calculation);

            return [
                'rules' => false,
                'calculation' => $calculation,
                'allocation' => (new ArbitrageAllocator($calculation))->allocate(),
            ];
        }

        $principal = (new ArbitrageAllocator(['from' => $cycle['from'], 'pool_amount' => '0.00']))
            ->allocate()['total_principal'];

        $previousEnd = DB::table('arbitrage_cycles')->max('end_date');
        $elapsed = ArbitragePoolRules::elapsedDays(
            $previousEnd ? substr((string) $previousEnd, 0, 10) : null,
            $cycle['from'],
            $cycle['to']
        );

        $debts = ArbitrageDebts::asAt($cycle['to']);
        $rules = ArbitragePoolRules::calculate($calculation['total_net_profit'], $debts['overdue'], $principal, $elapsed);

        $cover = (new ArbitrageCompanyPosition($cycle['to']))->calculate();

        if ($cover['cover_ratio'] !== null && bccomp($cover['cover_ratio'], '999999', 4) > 0) {
            $cover['cover_ratio'] = '999999.0000';
        }

        $calculation = array_merge($calculation, [
            'rules_version' => ArbitrageRulesVersion::CURRENT,
            'rate' => $rules['rate'],
            'pool_amount' => $rules['pool'],
            'elapsed_days' => $rules['elapsed_days'],
            'overdue_debts' => $rules['overdue_debts'],
            'profit_after_debts' => $rules['base'],
            'pool_before_cap' => $rules['raw_pool'],
            'annual_cap' => $rules['annual_cap'],
            'return_cap' => $rules['return_cap'],
            'excess_amount' => $rules['excess'],
            'limited_by' => $rules['binding'],
            'annualised_return_percent' => $rules['annualised_return_percent'],
            'principal_at_start' => $principal,
            'cover' => $cover,
        ]);

        $calculation = self::withExpenseEffect($calculation);

        return [
            'rules' => true,
            'calculation' => $calculation,
            'allocation' => (new ArbitrageAllocator($calculation))->allocate(),
        ];
    }
}
