<?php

namespace Tests\Feature\Arbitrage;

use App\Support\Arbitrage\ArbitragePoolRules;
use Tests\TestCase;

class ArbitrageReturnCapTest extends TestCase
{
    public function test_default_ceiling_is_thirty_percent_a_year(): void
    {
        $this->assertSame('0.3000', ArbitragePoolRules::annualCap());
    }

    public function test_pool_is_held_to_the_ceiling_when_profit_is_large(): void
    {
        $r = ArbitragePoolRules::calculate('500000.00', '0.00', '122000.00', 7);

        $this->assertSame('cap', $r['binding']);
        $this->assertSame('701.92', $r['return_cap']);
        $this->assertSame('701.92', $r['pool']);
        $this->assertSame('30.00', $r['annualised_return_percent']);
        $this->assertSame('74298.08', $r['excess']);
    }

    public function test_pool_is_below_the_ceiling_when_profit_is_small(): void
    {
        $r = ArbitragePoolRules::calculate('1000.00', '0.00', '122000.00', 7);

        $this->assertSame('rate', $r['binding']);
        $this->assertSame('150.00', $r['pool']);
        $this->assertSame('0.00', $r['excess']);
    }

    public function test_loss_cycle_pays_nothing(): void
    {
        $r = ArbitragePoolRules::calculate('-5000.00', '0.00', '122000.00', 7);

        $this->assertSame('0.00', $r['pool']);
        $this->assertSame('no_profit', $r['binding']);
    }

    public function test_terms_version_is_draft_2(): void
    {
        $this->assertSame('draft-2', config('arbitrage.terms_version'));
    }
}
