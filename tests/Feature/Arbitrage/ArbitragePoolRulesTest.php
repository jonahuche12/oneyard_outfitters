<?php

namespace Tests\Feature\Arbitrage;

use App\Support\Arbitrage\ArbitragePoolRules;
use Tests\TestCase;

class ArbitragePoolRulesTest extends TestCase
{
    private function rules(string $profit, string $debts, string $principal, int $days): array
    {
        return ArbitragePoolRules::calculate($profit, $debts, $principal, $days, '0.1500', '0.1500');
    }

    public function test_the_pool_is_the_rate_times_profit_when_the_cap_is_not_reached(): void
    {
        $result = $this->rules('100.00', '0.00', '1000000.00', 7);

        $this->assertSame('15.00', $result['raw_pool']);
        $this->assertSame('15.00', $result['pool']);
        $this->assertSame('0.00', $result['excess']);
        $this->assertSame('rate', $result['binding']);
    }

    public function test_the_annual_return_cap_limits_the_pool_and_the_excess_stays_with_the_company(): void
    {
        $result = $this->rules('1000.00', '0.00', '10000.00', 7);

        $this->assertSame('150.00', $result['raw_pool']);
        $this->assertSame('28.77', $result['return_cap']);
        $this->assertSame('28.77', $result['pool']);
        $this->assertSame('121.23', $result['excess']);
        $this->assertSame('cap', $result['binding']);
        $this->assertSame('15.00', $result['annualised_return_percent']);
    }

    public function test_overdue_debts_reduce_the_profit_before_the_share_is_taken(): void
    {
        $result = $this->rules('1000.00', '400.00', '10000000.00', 7);

        $this->assertSame('600.00', $result['base']);
        $this->assertSame('90.00', $result['raw_pool']);
        $this->assertSame('90.00', $result['pool']);
    }

    public function test_debts_at_or_above_the_profit_leave_nothing_to_share(): void
    {
        $result = $this->rules('300.00', '500.00', '10000000.00', 7);

        $this->assertSame('0.00', $result['base']);
        $this->assertSame('0.00', $result['pool']);
        $this->assertSame('debts', $result['binding']);
    }

    public function test_a_loss_or_zero_profit_pays_nothing(): void
    {
        foreach (['-50.00', '0.00'] as $profit) {
            $result = $this->rules($profit, '0.00', '1000000.00', 7);

            $this->assertSame('0.00', $result['pool']);
            $this->assertSame('0.00', $result['excess']);
            $this->assertSame('no_profit', $result['binding']);
        }
    }

    public function test_the_share_rounds_half_up_to_the_cent(): void
    {
        $result = $this->rules('333.30', '0.00', '100000000.00', 7);

        $this->assertSame('50.00', $result['raw_pool']);
    }

    public function test_no_principal_means_nothing_is_payable_and_the_share_stays_with_the_company(): void
    {
        $result = $this->rules('1000.00', '0.00', '0.00', 7);

        $this->assertSame('0.00', $result['return_cap']);
        $this->assertSame('0.00', $result['pool']);
        $this->assertSame('150.00', $result['excess']);
        $this->assertNull($result['annualised_return_percent']);
    }

    public function test_the_rate_and_cap_come_from_config_when_not_given(): void
    {
        config(['arbitrage.rules.rate' => 0.10, 'arbitrage.rules.annual_cap' => 0.12]);

        $result = ArbitragePoolRules::calculate('1000.00', '0.00', '100000000.00', 7);

        $this->assertSame('0.1000', $result['rate']);
        $this->assertSame('0.1200', $result['annual_cap']);
        $this->assertSame('100.00', $result['raw_pool']);
    }

    public function test_a_longer_gap_between_cycles_raises_the_cap(): void
    {
        $short = $this->rules('100000.00', '0.00', '100000.00', 7);
        $long = $this->rules('100000.00', '0.00', '100000.00', 14);

        $this->assertSame('287.67', $short['return_cap']);
        $this->assertSame('575.34', $long['return_cap']);
    }

    public function test_elapsed_days_for_the_first_cycle_and_the_ones_after(): void
    {
        $this->assertSame(6, ArbitragePoolRules::elapsedDays(null, '2026-01-05', '2026-01-10'));
        $this->assertSame(7, ArbitragePoolRules::elapsedDays('2026-01-10', '2026-01-12', '2026-01-17'));
        $this->assertSame(1, ArbitragePoolRules::elapsedDays('2026-01-10', '2026-01-10', '2026-01-10'));
        $this->assertSame(9, ArbitragePoolRules::elapsedDays('2026-01-27', '2026-01-28', '2026-02-05'));
    }

    public function test_the_profit_needed_for_a_target_return(): void
    {
        $this->assertSame('800000.00', ArbitragePoolRules::profitNeededForTarget('1000000.00', '12', '0.1500'));
        $this->assertSame('1000000.00', ArbitragePoolRules::profitNeededForTarget('1000000.00', '15', '0.1500'));
        $this->assertSame('0.00', ArbitragePoolRules::profitNeededForTarget('1000000.00', '12', '0.0000'));
    }
}
