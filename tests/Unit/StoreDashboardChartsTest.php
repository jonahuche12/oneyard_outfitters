<?php

namespace Tests\Unit;

use App\Support\Stores\StoreDashboardCharts as C;
use PHPUnit\Framework\TestCase;

class StoreDashboardChartsTest extends TestCase
{
    private function latest(array $o = []): array
    {
        return array_merge([
            'closing_total' => '1000.00', 'confirmed' => '400.00',
            'pending' => '100.00', 'still_to_submit' => '500.00',
        ], $o);
    }

    public function test_remittance_slices_partition_the_close(): void
    {
        $c = C::remittance($this->latest());

        $this->assertSame('doughnut', $c['type']);
        $this->assertSame([400.0, 100.0, 500.0], $c['datasets'][0]['data']);
        $this->assertSame(1000.0, array_sum($c['datasets'][0]['data']));
        $this->assertFalse($c['over_remitted']);
    }

    public function test_remittance_zero_slice_is_dropped_with_its_colour(): void
    {
        $c = C::remittance($this->latest(['pending' => '0.00', 'still_to_submit' => '600.00']));

        $this->assertSame(['Confirmed by finance', 'Still to submit'], $c['labels']);
        $this->assertSame(['#059669', '#f59e0b'], $c['datasets'][0]['colors']);
    }

    public function test_remittance_flags_over_remittance_and_skips_zero_close(): void
    {
        $over = C::remittance($this->latest(['confirmed' => '900.00', 'pending' => '300.00', 'still_to_submit' => '0.00']));
        $this->assertTrue($over['over_remitted']);

        $this->assertNull(C::remittance($this->latest(['closing_total' => '0.00'])));
        $this->assertNull(C::remittance(null));
    }

    public function test_pie_folds_small_slices_into_other(): void
    {
        $map = [];
        foreach (range(1, 9) as $n) {
            $map["cat_$n"] = (string) (100 - $n);
        }

        $c = C::expensesByCategory($map);

        $this->assertCount(6, $c['labels']);
        $this->assertSame('Other', end($c['labels']));
        $this->assertEqualsWithDelta(array_sum(array_map('floatval', $map)), array_sum($c['datasets'][0]['data']), 0.001);
    }

    public function test_empty_inputs_return_null(): void
    {
        $this->assertNull(C::expensesByCategory([]));
        $this->assertNull(C::paymentMethods(['cash' => '0.00']));
        $this->assertNull(C::marginByUnit([]));
        $this->assertNull(C::topItems([]));
        $this->assertNull(C::remittedByDay([['counted_total' => null]]));
        $this->assertNull(C::receivablesAge([['label' => '0-7', 'amount' => '0.00']]));
        $this->assertSame([], C::stockComparison([]));
    }

    public function test_stock_charts_are_split_by_unit_and_never_mixed(): void
    {
        $row = fn ($d, $u, $lvl) => [
            'description' => $d, 'unit' => $u, 'computed_available' => (string) $lvl, 'level_available' => (string) $lvl,
            'opening' => '1', 'added' => '0', 'received' => '0', 'sold' => '0', 'sent_out' => '0',
        ];

        $charts = C::stockComparison([$row('A', 'yard', 5), $row('B', 'kg', 7), $row('C', 'yard', 9)]);

        $this->assertSame(['kg', 'yard'], array_keys($charts));
        $this->assertSame(['C', 'A'], $charts['yard']['labels']);
        $this->assertSame('quantity', $charts['yard']['format']);
        $this->assertTrue(C::stockMovements([$row('A', 'yard', 5)])['yard']['stacked']);
    }

    public function test_stock_items_beyond_fifteen_fold_into_others(): void
    {
        $items = [];
        foreach (range(1, 18) as $n) {
            $items[] = [
                'description' => "I$n", 'unit' => 'yard', 'computed_available' => (string) $n, 'level_available' => (string) $n,
                'opening' => '0', 'added' => '0', 'received' => '0', 'sold' => '0', 'sent_out' => '0',
            ];
        }

        $yard = C::stockComparison($items)['yard'];

        $this->assertCount(16, $yard['labels']);
        $this->assertSame('Others (3)', end($yard['labels']));
        $this->assertSame(6.0, end($yard['datasets'][1]['data'])); // 1+2+3
    }

    public function test_item_without_unit_data_is_omitted(): void
    {
        $zero = ['description' => 'Z', 'unit' => 'yard', 'computed_available' => '0', 'level_available' => '0',
            'opening' => '0', 'added' => '0', 'received' => '0', 'sold' => '0', 'sent_out' => '0'];

        $this->assertSame([], C::stockComparison([$zero]));
    }
}
