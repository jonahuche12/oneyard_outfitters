<?php

namespace Tests\Feature\Stores;

use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\StoreRemittance;
use App\Models\User;
use App\Support\Stores\StorePoolCalculator;
use App\Support\Stores\StorePoolCycleBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class StorePoolCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 12:00:00');
        config([
            'stores.pool_cutover_date' => null,
            'stores.pool_cycle_days' => 6,
            'stores.pool_rate' => 0.05,
            'stores.pool_cap' => 15000,
            'stores.pool_reserve_share' => 0.30,
            'stores.remittance_flag_days' => 2,
            'stores.timezone' => 'Africa/Lagos',
        ]);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->store = Store::query()->create([
            'name' => 'Pool Store',
            'code' => 'POOL01',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- fixtures ----

    /** Insert a row, filling any required column that was not supplied. */
    private function insert(string $table, array $values): int
    {
        foreach (Schema::getColumns($table) as $col) {
            $name = $col['name'];
            if (array_key_exists($name, $values) || $col['auto_increment']) {
                continue;
            }
            if (in_array($name, ['created_at', 'updated_at'], true)) {
                $values[$name] = now()->toDateTimeString();
                continue;
            }
            if ($col['nullable'] || $col['default'] !== null) {
                continue;
            }
            $type = strtolower($col['type_name']);
            $values[$name] = match (true) {
                str_ends_with($name, '_by') || str_ends_with($name, '_id') => $this->user->id,
                str_contains($type, 'bool') || str_contains($type, 'tinyint') => 0,
                str_contains($type, 'int') || str_contains($type, 'decimal')
                    || str_contains($type, 'float') || str_contains($type, 'double') => 0,
                $type === 'date' => '2026-12-01',
                str_contains($type, 'time') => now()->toDateTimeString(),
                str_contains($type, 'json') => '{}',
                default => 'x',
            };
        }

        return (int) DB::table($table)->insertGetId($values);
    }

    private function record(string $date, ?string $closing = '0.00'): int
    {
        $values = [
            'store_id' => $this->store->id,
            'business_date' => $date,
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
        ];

        if ($closing !== null) {
            $values += [
                'closing_cash' => $closing,
                'closing_bank' => '0.00',
                'closed_by' => $this->user->id,
            ];
        }

        return $this->insert('store_daily_cash_records', $values);
    }

    /** @return array<string,int> date => record id */
    private function closedDays(array $dates, string $closing = '0.00'): array
    {
        $ids = [];
        foreach ($dates as $date) {
            $ids[$date] = $this->record($date, $closing);
        }

        return $ids;
    }

    private const SIX = [
        '2026-12-01', '2026-12-02', '2026-12-03',
        '2026-12-04', '2026-12-05', '2026-12-06',
    ];

    private function sale(string $soldAtUtc, string $total, string $cost, ?string $paid = null): void
    {
        $item = StockItem::query()->create([
            'store_id' => $this->store->id,
            'description' => 'Item '.str()->random(5),
            'category' => 'Test',
            'grade' => 'A',
            'unit' => 'yard',
            'is_raw' => false,
            'unit_cost' => '1000.000000',
            'suggested_price' => '1500.00',
            'current_market_price' => '1500.00',
            'approval_status' => 'approved',
            'created_by' => $this->user->id,
        ]);

        $sale = StockSale::query()->create([
            'store_id' => $this->store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => $total,
            'sold_at' => $soldAtUtc,
            'created_by' => $this->user->id,
        ]);

        StockSaleItem::query()->create([
            'stock_sale_id' => $sale->id,
            'stock_item_id' => $item->id,
            'quantity' => '10.000',
            'unit_selling_price' => bcdiv($total, '10', 2),
            'line_total' => $total,
            'unit_cost_snapshot' => bcdiv($cost, '10', 6),
            'line_cost_snapshot' => $cost,
        ]);

        if ($paid !== null) {
            StockSalePayment::query()->create([
                'stock_sale_id' => $sale->id,
                'amount' => $paid,
                'tip_amount' => '0.00',
                'payment_method' => 'cash',
                'paid_at' => $soldAtUtc,
                'received_by' => $this->user->id,
            ]);
        }
    }

    private function remit(int $recordId, string $date, string $status, string $submittedAtUtc): void
    {
        StoreRemittance::query()->create([
            'store_id' => $this->store->id,
            'store_daily_cash_record_id' => $recordId,
            'business_date' => $date,
            'amount_cash' => '1000.00',
            'amount_bank' => '0.00',
            'method' => StoreRemittance::METHOD_CASH_HANDOVER,
            'status' => $status,
            'submitted_by' => $this->user->id,
            'submitted_at' => $submittedAtUtc,
        ]);
    }

    private function cycle(): array
    {
        return (new StorePoolCycleBuilder($this->store))->next();
    }

    private function poolResult(): array
    {
        return (new StorePoolCalculator($this->store, $this->cycle()))->calculate();
    }

    // ---- cycle builder ----

    public function test_five_closed_days_do_not_make_a_cycle(): void
    {
        $this->closedDays(array_slice(self::SIX, 0, 5));

        $cycle = $this->cycle();

        $this->assertFalse($cycle['ready']);
        $this->assertCount(5, $cycle['days']);
        $this->assertSame(1, $cycle['cycle_number']);
    }

    public function test_six_closed_days_make_a_ready_cycle(): void
    {
        $this->closedDays(self::SIX);

        $cycle = $this->cycle();

        $this->assertTrue($cycle['ready']);
        $this->assertSame('2026-12-01', $cycle['from']);
        $this->assertSame('2026-12-06', $cycle['to']);
        $this->assertSame([], $cycle['unclosed_in_span']);
    }

    public function test_days_in_a_saved_cycle_are_skipped(): void
    {
        $ids = $this->closedDays([...self::SIX, '2026-12-07']);

        $cycleId = $this->insert('store_pool_cycles', [
            'store_id' => $this->store->id,
            'cycle_number' => 1,
            'start_date' => '2026-12-01',
            'status' => 'accumulating',
        ]);
        $this->insert('store_pool_cycle_days', [
            'store_pool_cycle_id' => $cycleId,
            'store_daily_cash_record_id' => $ids['2026-12-01'],
            'business_date' => '2026-12-01',
        ]);

        $cycle = $this->cycle();

        $this->assertSame(2, $cycle['cycle_number']);
        $this->assertTrue($cycle['ready']);
        $this->assertSame('2026-12-02', $cycle['from']);
        $this->assertSame('2026-12-07', $cycle['to']);
    }

    public function test_days_before_the_cutover_date_are_ignored(): void
    {
        config(['stores.pool_cutover_date' => '2026-12-03']);
        $this->closedDays(self::SIX);

        $cycle = $this->cycle();

        $this->assertFalse($cycle['ready']);
        $this->assertSame('2026-12-03', $cycle['days'][0]['business_date']);
    }

    public function test_an_unclosed_day_inside_the_span_holds_the_pool(): void
    {
        $this->closedDays(['2026-12-01', '2026-12-02', '2026-12-04', '2026-12-05', '2026-12-06', '2026-12-07']);
        $this->record('2026-12-03', null);

        $result = $this->poolResult();

        $this->assertSame(['2026-12-03'], $result['unclosed_in_span']);
        $this->assertContains('unclosed_days_in_cycle', $result['hold_reasons']);
    }

    public function test_calculator_rejects_an_incomplete_cycle(): void
    {
        $this->closedDays(array_slice(self::SIX, 0, 3));

        $this->expectException(InvalidArgumentException::class);

        $this->poolResult();
    }

    // ---- calculator ----

    public function test_no_sales_gives_a_zero_pool(): void
    {
        $this->closedDays(self::SIX);

        $result = $this->poolResult();

        $this->assertSame('0.00', $result['capped_amount']);
        $this->assertSame('0.00', $result['pool_amount']);
        $this->assertSame('0.00', $result['reserve_amount']);
        $this->assertSame('0.00', $result['staff_amount']);
    }

    public function test_collected_share_scales_the_margin(): void
    {
        $this->closedDays(self::SIX);
        $this->sale('2026-12-02 10:00:00', '100000.00', '40000.00', '50000.00');

        $result = $this->poolResult();

        $this->assertSame('0.5000', $result['collection_ratio']);
        $this->assertSame('60000.00', $result['gross_margin']);
        $this->assertSame('30000.00', $result['collected_margin']);
    }

    public function test_collections_above_revenue_are_capped_at_one(): void
    {
        $this->closedDays(self::SIX);
        $this->sale('2026-12-02 10:00:00', '100000.00', '40000.00', '150000.00');

        $result = $this->poolResult();

        $this->assertSame('1.0000', $result['collection_ratio']);
        $this->assertSame('60000.00', $result['collected_margin']);
    }

    public function test_the_pool_cap_applies(): void
    {
        $this->closedDays(self::SIX);
        $this->sale('2026-12-02 10:00:00', '1000000.00', '400000.00', '1000000.00');

        $result = $this->poolResult();

        $this->assertSame('600000.00', $result['net_profit']);
        $this->assertSame('15000.00', $result['capped_amount']);
    }

    public function test_performance_factor_weights_and_pool_split(): void
    {
        $this->closedDays(self::SIX);
        $this->sale('2026-12-02 10:00:00', '10000.00', '4000.00', '10000.00');

        $result = $this->poolResult();

        $this->assertSame(1, $result['components']['active_sales_days']);
        $this->assertSame(6, $result['components']['on_time_remittance_days']);
        $this->assertTrue($result['components']['stock_balanced']);
        $this->assertSame('300.00', $result['capped_amount']);
        $this->assertSame('0.6667', $result['performance_factor']);
        $this->assertSame('200.01', $result['pool_amount']);
        $this->assertSame('60.00', $result['reserve_amount']);
        $this->assertSame('140.01', $result['staff_amount']);
        $this->assertSame([], $result['hold_reasons']);
    }

    public function test_stock_variance_removes_its_weight_and_holds_the_pool(): void
    {
        $this->closedDays(self::SIX);
        $this->sale('2026-12-02 10:00:00', '10000.00', '4000.00', '10000.00');

        $item = StockItem::query()->first();
        $this->insert('stock_levels', [
            'stock_item_id' => $item->id,
            'store_id' => $this->store->id,
            'quantity' => '5.000',
        ]);

        $result = $this->poolResult();

        $this->assertFalse($result['components']['stock_balanced']);
        $this->assertSame('0.5667', $result['performance_factor']);
        $this->assertContains('stock_variance', $result['hold_reasons']);
    }

    public function test_rejected_and_late_remittances_are_not_on_time(): void
    {
        $ids = $this->closedDays(array_slice(self::SIX, 1));
        $first = $this->record('2026-12-01', '1000.00');

        // Five zero-balance days are on time by default; the 1,000 day is not yet covered.
        $this->assertSame(5, $this->poolResult()['components']['on_time_remittance_days']);

        $this->remit($first, '2026-12-01', 'rejected', '2026-12-01 12:00:00');
        $this->assertSame(5, $this->poolResult()['components']['on_time_remittance_days']);

        // Deadline is the end of 2 Dec Lagos time; 5 Dec is late.
        $this->remit($first, '2026-12-01', 'pending', '2026-12-05 10:00:00');
        $this->assertSame(5, $this->poolResult()['components']['on_time_remittance_days']);

        $this->remit($first, '2026-12-01', 'pending', '2026-12-02 10:00:00');
        $this->assertSame(6, $this->poolResult()['components']['on_time_remittance_days']);
        $this->assertCount(5, $ids);
    }

    public function test_sales_days_use_lagos_dates(): void
    {
        $this->closedDays(self::SIX);

        // 23:30 UTC on 30 Nov is 00:30 on 1 Dec in Lagos: inside the cycle.
        $this->sale('2026-11-30 23:30:00', '1000.00', '400.00');
        $this->assertSame(1, $this->poolResult()['components']['active_sales_days']);

        // 23:30 UTC on 6 Dec is 00:30 on 7 Dec in Lagos: outside the cycle.
        $this->sale('2026-12-06 23:30:00', '1000.00', '400.00');
        $this->assertSame(1, $this->poolResult()['components']['active_sales_days']);
    }
}
