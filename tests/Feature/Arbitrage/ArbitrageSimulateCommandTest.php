<?php

namespace Tests\Feature\Arbitrage;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArbitrageSimulateCommandTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.cycle_days' => 6, 'arbitrage.cutover_date' => null]);
        $this->userId = User::factory()->create()->id;
    }

    private function closeDays(int $count, string $from = '2026-01-05'): void
    {
        $storeId = DB::table('stores')->insertGetId([
            'name' => 'Sim Store',
            'code' => 'SIM01',
            'type' => 'store',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 0; $i < $count; $i++) {
            DB::table('store_daily_cash_records')->insert([
                'store_id' => $storeId,
                'business_date' => Carbon::parse($from)->addDays($i)->toDateString(),
                'opening_cash' => '0.00',
                'opening_bank' => '0.00',
                'closing_cash' => '100.00',
                'closing_bank' => '100.00',
                'opened_by' => $this->userId,
                'closed_by' => $this->userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_it_requires_a_valid_principal(): void
    {
        $this->artisan('arbitrage:simulate')
            ->expectsOutputToContain('total partner principal')
            ->assertFailed();

        $this->artisan('arbitrage:simulate', ['--principal' => 'abc'])->assertFailed();
        $this->artisan('arbitrage:simulate', ['--principal' => '0'])->assertFailed();
    }

    public function test_it_rejects_bad_options(): void
    {
        $this->artisan('arbitrage:simulate', ['--principal' => '1000000', '--from' => '05-01-2026'])->assertFailed();
        $this->artisan('arbitrage:simulate', ['--principal' => '1000000', '--rate' => '1.5'])->assertFailed();
        $this->artisan('arbitrage:simulate', ['--principal' => '1000000', '--cap' => '0'])->assertFailed();
        $this->artisan('arbitrage:simulate', ['--principal' => '1000000', '--cycles' => '-1'])->assertFailed();
    }

    public function test_it_says_so_when_there_is_no_complete_cycle(): void
    {
        $this->closeDays(5);

        $this->artisan('arbitrage:simulate', ['--principal' => '1000000'])
            ->expectsOutputToContain('No complete cycle')
            ->assertSuccessful();
    }

    public function test_it_replays_complete_cycles_and_writes_nothing(): void
    {
        $this->closeDays(13);

        $this->artisan('arbitrage:simulate', ['--principal' => '1000000'])
            ->expectsOutputToContain('Cycles replayed: 2')
            ->expectsOutputToContain('Principal assumed: NGN 1,000,000.00')
            ->expectsOutputToContain('Yearly net profit needed for a 12% return')
            ->expectsOutputToContain('Nothing was written.')
            ->assertSuccessful();

        $this->assertSame(0, DB::table('arbitrage_cycles')->count());
        $this->assertSame(0, DB::table('arbitrage_pools')->count());
        $this->assertSame(0, DB::table('staff_wallet_entries')->count());
    }

    public function test_it_can_show_only_the_last_cycles(): void
    {
        $this->closeDays(18);

        $this->artisan('arbitrage:simulate', ['--principal' => '1000000', '--cycles' => '1'])
            ->expectsOutputToContain('Cycles replayed: 1')
            ->assertSuccessful();
    }

    public function test_the_rate_and_cap_can_be_overridden(): void
    {
        $this->closeDays(6);

        $this->artisan('arbitrage:simulate', ['--principal' => '1000000', '--rate' => '0.1', '--cap' => '0.12'])
            ->expectsOutputToContain('Rules: 10% of profit after overdue debts, capped at 12% a year on principal.')
            ->assertSuccessful();
    }
}
