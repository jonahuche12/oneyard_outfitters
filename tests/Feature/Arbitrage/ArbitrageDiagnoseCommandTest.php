<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitragePrincipalEntry;
use App\Models\StoreRemittance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArbitrageDiagnoseCommandTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'arbitrage.cycle_days' => 6,
            'arbitrage.cutover_date' => null,
            'arbitrage.rules.effective_date' => null,
        ]);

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

    private function record(int $storeId, string $date, bool $closed = true): int
    {
        return DB::table('store_daily_cash_records')->insertGetId([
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

    private function closeDays(int $storeId, int $days, string $from = '2026-01-05'): void
    {
        for ($i = 0; $i < $days; $i++) {
            $this->record($storeId, Carbon::parse($from)->addDays($i)->toDateString());
        }
    }

    private function principal(string $effectiveAfter): void
    {
        ArbitragePrincipalEntry::query()->create([
            'user_id' => User::factory()->create()->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => '10000.00',
            'effective_after' => $effectiveAfter,
        ]);
    }

    public function test_with_no_closed_days_it_says_none_is_waiting_and_that_remittances_do_not_count(): void
    {
        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('Remittances do not create business days')
            ->assertSuccessful();
    }

    public function test_too_few_closed_days_are_reported_with_the_numbers(): void
    {
        $this->closeDays($this->store('A'), 2);

        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('Only 2 of the 6 closed business days needed are waiting')
            ->assertSuccessful();
    }

    public function test_a_remittance_on_a_day_does_not_make_it_a_business_day(): void
    {
        $storeId = $this->store('A');
        $recordId = $this->record($storeId, '2026-01-05');

        StoreRemittance::query()->create([
            'store_id' => $storeId,
            'store_daily_cash_record_id' => $recordId,
            'business_date' => '2026-01-05',
            'amount_cash' => '100.00',
            'amount_bank' => '0.00',
            'method' => StoreRemittance::METHOD_CASH_HANDOVER,
            'status' => 'pending',
            'submitted_by' => $this->userId,
            'submitted_at' => now(),
        ]);

        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('Only 1 of the 6 closed business days needed are waiting')
            ->assertSuccessful();
    }

    public function test_a_ready_cycle_with_no_principal_says_nothing_can_be_shared(): void
    {
        $this->closeDays($this->store('A'), 6);

        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('Ready: yes')
            ->expectsOutputToContain('Net profit for these days is NGN 0.00')
            ->expectsOutputToContain('No partner has any confirmed principal yet')
            ->assertSuccessful();
    }

    public function test_principal_that_starts_after_the_cycle_is_explained(): void
    {
        $this->closeDays($this->store('A'), 6);
        $this->principal('2026-02-01');

        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('none of it started before 2026-01-05')
            ->assertSuccessful();
    }

    public function test_principal_that_counts_gives_no_timing_warning(): void
    {
        $this->closeDays($this->store('A'), 6);
        $this->principal('2025-12-31');

        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('Partner principal counted at the cycle start: NGN 10,000.00')
            ->doesntExpectOutputToContain('none of it started before')
            ->assertSuccessful();
    }

    public function test_an_open_store_day_in_the_cycle_is_reported_as_a_hold(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeDays($a, 6);
        $this->record($b, '2026-01-08', false);

        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('Still open: Store B on 2026-01-08')
            ->expectsOutputToContain('On hold: a store opened a day inside this cycle')
            ->assertSuccessful();
    }

    public function test_several_queued_cycles_are_pointed_out(): void
    {
        $this->closeDays($this->store('A'), 12);

        $this->artisan('arbitrage:diagnose')
            ->expectsOutputToContain('2 complete cycles are queued')
            ->assertSuccessful();
    }

    public function test_it_writes_nothing(): void
    {
        $this->closeDays($this->store('A'), 6);
        $this->principal('2025-12-31');

        $this->artisan('arbitrage:diagnose')->assertSuccessful();

        $this->assertSame(0, DB::table('arbitrage_cycles')->count());
        $this->assertSame(0, DB::table('arbitrage_pools')->count());
        $this->assertSame(0, DB::table('staff_wallet_entries')->count());
    }
}
