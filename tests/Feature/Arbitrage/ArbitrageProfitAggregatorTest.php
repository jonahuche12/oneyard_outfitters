<?php

namespace Tests\Feature\Arbitrage;

use App\Models\Store;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageCycleBuilder;
use App\Support\Arbitrage\ArbitrageProfitAggregator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class ArbitrageProfitAggregatorTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.cycle_days' => 6, 'arbitrage.cutover_date' => null, 'arbitrage.pool_rate' => 0.05]);
        $this->userId = User::factory()->create()->id;
    }

    private function store(string $code): int
    {
        return DB::table('stores')->insertGetId([
            'name' => 'Store '.$code,
            'code' => $code,
            'type' => 'store',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function record(int $storeId, string $date, bool $closed = true): void
    {
        DB::table('store_daily_cash_records')->insert([
            'store_id' => $storeId,
            'business_date' => $date,
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => $closed ? '100.00' : null,
            'closing_bank' => $closed ? '100.00' : null,
            'opened_by' => $this->userId,
            'closed_by' => $closed ? $this->userId : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function closeSixDays(int $storeId, int $days = 6): void
    {
        for ($i = 0; $i < $days; $i++) {
            $this->record($storeId, \Carbon\Carbon::parse('2026-01-05')->addDays($i)->toDateString());
        }
    }

    private function profit(string $net): array
    {
        return [
            'revenue' => '1000.00',
            'collections' => '1000.00',
            'collected_margin' => '300.00',
            'operating_expenses' => '50.00',
            'net_profit' => $net,
        ];
    }

    private function aggregate(array $profitsByStore, ?array &$calls = null): array
    {
        $calls = [];
        $cycle = (new ArbitrageCycleBuilder())->next();

        $resolver = function (Store $store, string $from, string $to) use ($profitsByStore, &$calls) {
            $calls[] = [$store->id, $from, $to];

            return $this->profit($profitsByStore[$store->id]);
        };

        return (new ArbitrageProfitAggregator($cycle, $resolver))->calculate();
    }

    public function test_store_profits_are_added_and_the_pool_is_five_percent(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->closeSixDays($b);

        $result = $this->aggregate([$a => '300.00', $b => '100.00']);

        $this->assertSame('400.00', $result['total_net_profit']);
        $this->assertSame('0.0500', $result['rate']);
        $this->assertSame('20.00', $result['pool_amount']);
        $this->assertSame([], $result['hold_reasons']);
        $this->assertCount(2, $result['stores']);
    }

    public function test_a_store_with_a_loss_reduces_the_total(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->closeSixDays($b);

        $result = $this->aggregate([$a => '300.00', $b => '-100.00']);

        $this->assertSame('200.00', $result['total_net_profit']);
        $this->assertSame('10.00', $result['pool_amount']);
    }

    public function test_a_loss_week_pays_nothing(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->closeSixDays($b);

        $result = $this->aggregate([$a => '100.00', $b => '-250.00']);

        $this->assertSame('-150.00', $result['total_net_profit']);
        $this->assertSame('0.00', $result['pool_amount']);
    }

    public function test_a_zero_total_pays_nothing(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->closeSixDays($b);

        $result = $this->aggregate([$a => '100.00', $b => '-100.00']);

        $this->assertSame('0.00', $result['total_net_profit']);
        $this->assertSame('0.00', $result['pool_amount']);
    }

    public function test_the_pool_rounds_half_up_to_the_cent(): void
    {
        $a = $this->store('A');
        $this->closeSixDays($a);

        $result = $this->aggregate([$a => '333.30']);

        $this->assertSame('16.67', $result['pool_amount']);
    }

    public function test_the_rate_comes_from_config(): void
    {
        config(['arbitrage.pool_rate' => 0.10]);
        $a = $this->store('A');
        $this->closeSixDays($a);

        $result = $this->aggregate([$a => '200.00']);

        $this->assertSame('0.1000', $result['rate']);
        $this->assertSame('20.00', $result['pool_amount']);
    }

    public function test_each_store_reports_its_closed_days_and_the_resolver_gets_the_cycle_range(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->closeSixDays($b, 3);

        $result = $this->aggregate([$a => '100.00', $b => '50.00'], $calls);

        $byStore = collect($result['stores'])->keyBy('store_id');

        $this->assertSame(6, $byStore[$a]['closed_days']);
        $this->assertSame(3, $byStore[$b]['closed_days']);
        $this->assertSame('Store A', $byStore[$a]['store_name']);
        $this->assertSame('2026-01-05', $result['from']);
        $this->assertSame('2026-01-10', $result['to']);
        $this->assertContains([$a, '2026-01-05', '2026-01-10'], $calls);
        $this->assertContains([$b, '2026-01-05', '2026-01-10'], $calls);
    }

    public function test_a_store_with_no_closed_days_in_the_window_is_left_out(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->record($b, '2026-01-07', false);

        $result = $this->aggregate([$a => '100.00', $b => '999.00']);

        $this->assertSame([$a], array_column($result['stores'], 'store_id'));
        $this->assertSame('100.00', $result['total_net_profit']);
    }

    public function test_an_open_store_day_in_the_span_holds_the_cycle(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->record($b, '2026-01-08', false);

        $result = $this->aggregate([$a => '100.00']);

        $this->assertSame(['unclosed_days_in_cycle'], $result['hold_reasons']);
        $this->assertSame([['store_id' => $b, 'business_date' => '2026-01-08']], $result['unclosed_in_span']);
    }

    public function test_an_incomplete_cycle_is_rejected(): void
    {
        $a = $this->store('A');
        $this->closeSixDays($a, 5);

        $this->expectException(InvalidArgumentException::class);
        new ArbitrageProfitAggregator((new ArbitrageCycleBuilder())->next());
    }

    public function test_the_calculation_writes_nothing_and_is_repeatable(): void
    {
        $a = $this->store('A');
        $this->closeSixDays($a);

        $first = $this->aggregate([$a => '123.45']);
        $second = $this->aggregate([$a => '123.45']);

        $this->assertSame($first, $second);
        $this->assertSame(0, DB::table('arbitrage_cycles')->count());
        $this->assertSame(0, DB::table('arbitrage_pools')->count());
    }
}
