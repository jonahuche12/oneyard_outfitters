<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArbitrageRulesPoolPageTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'arbitrage.cycle_days' => 6,
            'arbitrage.cutover_date' => null,
            'arbitrage.rules.effective_date' => '2026-01-01',
            'arbitrage.rules.cover_threshold' => 1.25,
        ]);

        $this->seed(RbacSeeder::class);
        $this->userId = User::factory()->create()->id;

        $storeId = DB::table('stores')->insertGetId([
            'name' => 'Page Store',
            'code' => 'PAGE01',
            'type' => 'store',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 0; $i < 6; $i++) {
            DB::table('store_daily_cash_records')->insert([
                'store_id' => $storeId,
                'business_date' => Carbon::parse('2026-01-05')->addDays($i)->toDateString(),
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

    private function finance(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'finance')->firstOrFail());

        return $user->fresh();
    }

    private function partner(string $principal): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'arbitrage-partner')->firstOrFail());

        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ]);

        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => $principal,
            'effective_after' => '2025-12-31',
        ]);
    }

    public function test_the_preview_explains_the_new_rules_when_they_apply(): void
    {
        $this->partner('100.00');

        $this->actingAs($this->finance())
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('How the pool is worked out')
            ->assertSee('Return cap')
            ->assertSee('Overdue unpaid debts');
    }

    public function test_the_preview_keeps_the_original_layout_when_the_rules_are_not_in_force(): void
    {
        config(['arbitrage.rules.effective_date' => null]);
        $this->partner('100.00');

        $this->actingAs($this->finance())
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertDontSee('How the pool is worked out')
            ->assertDontSee('name="cover_ack_reason"', false);
    }

    public function test_a_cover_shortfall_shows_the_warning_and_the_reason_box(): void
    {
        $this->partner('1000.00');

        $this->actingAs($this->finance())
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('Cover is below the minimum')
            ->assertSee('name="cover_ack_reason"', false);
    }

    public function test_enough_cover_shows_no_reason_box(): void
    {
        $this->partner('100.00');

        $this->actingAs($this->finance())
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertDontSee('Cover is below the minimum')
            ->assertDontSee('name="cover_ack_reason"', false);
    }

    public function test_finalizing_a_shortfall_without_a_reason_is_refused(): void
    {
        $this->partner('1000.00');

        $this->actingAs($this->finance())
            ->from(route('arbitrage.pools.index'))
            ->post(route('arbitrage.pools.finalize'))
            ->assertSessionHasErrors('cover_ack_reason');

        $this->assertSame(0, ArbitragePool::query()->count());
    }

    public function test_finalizing_a_shortfall_with_a_reason_works_and_records_who_acknowledged(): void
    {
        $this->partner('1000.00');
        $finance = $this->finance();

        $this->actingAs($finance)
            ->post(route('arbitrage.pools.finalize'), ['cover_ack_reason' => 'Cash is held at head office.'])
            ->assertRedirect(route('arbitrage.pools.index'))
            ->assertSessionHasNoErrors();

        $pool = ArbitragePool::query()->sole();

        $this->assertSame('v2', $pool->rules_version);
        $this->assertSame($finance->id, $pool->cover_ack_by);
        $this->assertSame('Cash is held at head office.', $pool->cover_ack_reason);
    }
}
