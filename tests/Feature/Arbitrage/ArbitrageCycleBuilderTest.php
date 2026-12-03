<?php

namespace Tests\Feature\Arbitrage;

use App\Models\User;
use App\Support\Arbitrage\ArbitrageCycleBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArbitrageCycleBuilderTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.cycle_days' => 6, 'arbitrage.cutover_date' => null]);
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

    /** @param list<string> $dates */
    private function closeDays(int $storeId, array $dates): void
    {
        foreach ($dates as $date) {
            $this->record($storeId, $date);
        }
    }

    private function dates(string $from, int $count): array
    {
        $dates = [];
        $cursor = \Carbon\Carbon::parse($from);

        for ($i = 0; $i < $count; $i++) {
            $dates[] = $cursor->toDateString();
            $cursor->addDay();
        }

        return $dates;
    }

    private function unclosedKeys(array $cycle): array
    {
        return array_map(fn ($r) => $r['store_id'].'|'.$r['business_date'], $cycle['unclosed_in_span']);
    }

    public function test_no_closed_days_is_not_ready(): void
    {
        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertFalse($cycle['ready']);
        $this->assertSame(1, $cycle['cycle_number']);
        $this->assertSame([], $cycle['days']);
        $this->assertNull($cycle['from']);
        $this->assertNull($cycle['to']);
    }

    public function test_five_days_are_not_ready_and_six_are(): void
    {
        $store = $this->store('A');
        $this->closeDays($store, $this->dates('2026-01-05', 5));

        $this->assertFalse((new ArbitrageCycleBuilder())->next()['ready']);

        $this->record($store, '2026-01-10');
        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertTrue($cycle['ready']);
        $this->assertSame('2026-01-05', $cycle['from']);
        $this->assertSame('2026-01-10', $cycle['to']);
        $this->assertCount(6, $cycle['days']);
    }

    public function test_a_date_closed_by_two_stores_counts_once(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $dates = $this->dates('2026-01-05', 6);

        $this->closeDays($a, $dates);
        $this->closeDays($b, $dates);

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertTrue($cycle['ready']);
        $this->assertSame($dates, $cycle['days']);
    }

    public function test_a_date_closed_by_only_one_store_is_a_business_day(): void
    {
        $a = $this->store('A');
        $this->store('B');

        $this->closeDays($a, $this->dates('2026-01-05', 6));

        $this->assertTrue((new ArbitrageCycleBuilder())->next()['ready']);
    }

    public function test_a_date_that_is_only_open_is_not_a_business_day(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');

        $this->closeDays($a, $this->dates('2026-01-05', 5));
        $this->record($b, '2026-01-10', false);

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertFalse($cycle['ready']);
        $this->assertCount(5, $cycle['days']);
        $this->assertSame([$b.'|2026-01-10'], $this->unclosedKeys($cycle));
    }

    public function test_the_cutover_date_filters_earlier_days(): void
    {
        config(['arbitrage.cutover_date' => '2026-01-03']);
        $this->closeDays($this->store('A'), $this->dates('2026-01-01', 8));

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertSame('2026-01-03', $cycle['from']);
        $this->assertSame('2026-01-08', $cycle['to']);
    }

    public function test_saved_cycle_days_are_skipped_and_the_number_increments(): void
    {
        $this->closeDays($this->store('A'), $this->dates('2026-01-05', 16));

        $cycleId = DB::table('arbitrage_cycles')->insertGetId([
            'cycle_number' => 1,
            'start_date' => '2026-01-05',
            'end_date' => '2026-01-10',
            'status' => 'finalized',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($this->dates('2026-01-05', 6) as $date) {
            DB::table('arbitrage_cycle_days')->insert([
                'arbitrage_cycle_id' => $cycleId,
                'business_date' => $date,
                'created_at' => now(),
            ]);
        }

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertSame(2, $cycle['cycle_number']);
        $this->assertSame('2026-01-11', $cycle['from']);
        $this->assertSame('2026-01-16', $cycle['to']);
    }

    public function test_an_open_record_inside_the_span_is_listed_but_a_later_one_is_not(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');

        $this->closeDays($a, $this->dates('2026-01-05', 6));
        $this->record($b, '2026-01-08', false);
        $this->record($b, '2026-01-10', false);
        $this->record($b, '2026-01-12', false);

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertTrue($cycle['ready']);
        $this->assertSame([$b.'|2026-01-08', $b.'|2026-01-10'], $this->unclosedKeys($cycle));
    }

    public function test_gaps_between_business_days_do_not_matter(): void
    {
        $dates = ['2026-01-05', '2026-01-06', '2026-01-07', '2026-01-08', '2026-01-09', '2026-01-12'];
        $this->closeDays($this->store('A'), $dates);

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertTrue($cycle['ready']);
        $this->assertSame($dates, $cycle['days']);
        $this->assertSame('2026-01-12', $cycle['to']);
    }

    public function test_the_cycle_size_comes_from_config(): void
    {
        config(['arbitrage.cycle_days' => 3]);
        $this->closeDays($this->store('A'), $this->dates('2026-01-05', 4));

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->assertTrue($cycle['ready']);
        $this->assertSame(['2026-01-05', '2026-01-06', '2026-01-07'], $cycle['days']);
    }

    public function test_building_the_cycle_writes_nothing(): void
    {
        $this->closeDays($this->store('A'), $this->dates('2026-01-05', 6));

        (new ArbitrageCycleBuilder())->next();

        $this->assertSame(0, DB::table('arbitrage_cycles')->count());
        $this->assertSame(0, DB::table('arbitrage_cycle_days')->count());
    }
}
