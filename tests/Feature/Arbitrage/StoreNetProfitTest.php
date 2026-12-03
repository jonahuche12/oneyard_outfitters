<?php

namespace Tests\Feature\Arbitrage;

use App\Support\Arbitrage\StoreNetProfit;
use Tests\TestCase;

class StoreNetProfitTest extends TestCase
{
    private function performance(string $revenue, string $collections, string $margin, string $operating): array
    {
        return [
            'revenue' => $revenue,
            'collections' => $collections,
            'gross_margin' => $margin,
            'expenses' => ['operating' => $operating],
            'uncosted_lines' => 0,
        ];
    }

    public function test_margin_is_scaled_by_the_collected_share_then_expenses_are_deducted(): void
    {
        $result = StoreNetProfit::fromPerformance($this->performance('1000.00', '500.00', '400.00', '50.00'));

        $this->assertSame('0.5000', $result['collection_ratio']);
        $this->assertSame('200.00', $result['collected_margin']);
        $this->assertSame('150.00', $result['net_profit']);
    }

    public function test_collections_above_revenue_are_capped_at_the_full_margin(): void
    {
        $result = StoreNetProfit::fromPerformance($this->performance('100.00', '250.00', '40.00', '0.00'));

        $this->assertSame('1.0000', $result['collection_ratio']);
        $this->assertSame('40.00', $result['collected_margin']);
        $this->assertSame('40.00', $result['net_profit']);
    }

    public function test_no_revenue_means_no_margin_and_expenses_make_a_loss(): void
    {
        $result = StoreNetProfit::fromPerformance($this->performance('0.00', '500.00', '0.00', '120.00'));

        $this->assertSame('0.00', $result['collected_margin']);
        $this->assertSame('-120.00', $result['net_profit']);
    }

    public function test_collected_margin_rounds_half_up_to_the_cent(): void
    {
        $result = StoreNetProfit::fromPerformance($this->performance('3.00', '1.00', '1.00', '0.00'));

        $this->assertSame('0.33', $result['collected_margin']);

        $half = StoreNetProfit::fromPerformance($this->performance('2.00', '1.00', '0.01', '0.00'));

        $this->assertSame('0.01', $half['collected_margin']);
    }

    public function test_a_negative_margin_rounds_away_from_zero(): void
    {
        $result = StoreNetProfit::fromPerformance($this->performance('2.00', '1.00', '-0.01', '0.00'));

        $this->assertSame('-0.01', $result['collected_margin']);
    }
}
