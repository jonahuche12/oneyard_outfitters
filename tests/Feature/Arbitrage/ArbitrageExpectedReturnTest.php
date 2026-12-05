<?php

namespace Tests\Feature\Arbitrage;

use App\Support\Arbitrage\ArbitrageExpectedReturn;
use PHPUnit\Framework\TestCase;

class ArbitrageExpectedReturnTest extends TestCase
{
    public function test_no_history_gives_no_estimate(): void
    {
        $r = ArbitrageExpectedReturn::estimate('0.00', '0.00', 0, 0, '50000.00');

        $this->assertFalse($r['available']);
        $this->assertNull($r['cycle_percent']);
        $this->assertSame('50000.00', $r['counted']);
    }

    public function test_the_estimate_comes_from_credited_over_principal_days(): void
    {
        // 140 credited on 100,000 principal over 7 days: 0.0002 a day.
        $r = ArbitrageExpectedReturn::estimate('140.00', '700000.00', 7, 1, '50000.00');

        $this->assertTrue($r['available']);
        $this->assertSame('7.30', $r['annual_percent']);
        $this->assertSame('0.14', $r['cycle_percent']);
        $this->assertSame('70.00', $r['cycle_amount']);
        $this->assertFalse($r['capped']);
    }

    public function test_the_yearly_cap_limits_the_figures(): void
    {
        $r = ArbitrageExpectedReturn::estimate('140.00', '700000.00', 7, 1, '50000.00', '5.00');

        $this->assertTrue($r['capped']);
        $this->assertSame('5.00', $r['annual_percent']);
        $this->assertSame('47.95', $r['cycle_amount']);
    }

    public function test_a_cap_above_the_estimate_changes_nothing(): void
    {
        $r = ArbitrageExpectedReturn::estimate('140.00', '700000.00', 7, 1, '50000.00', '15.00');

        $this->assertFalse($r['capped']);
        $this->assertSame('7.30', $r['annual_percent']);
    }

    public function test_no_capital_this_cycle_gives_a_zero_amount(): void
    {
        $r = ArbitrageExpectedReturn::estimate('140.00', '700000.00', 7, 1, '0.00');

        $this->assertSame('0.00', $r['cycle_amount']);
        $this->assertSame('0.14', $r['cycle_percent']);
    }
}
