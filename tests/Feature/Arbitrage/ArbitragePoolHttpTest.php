<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArbitragePoolHttpTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['arbitrage.cycle_days' => 6, 'arbitrage.cutover_date' => null]);

        $this->seed(RbacSeeder::class);
        $this->userId = User::factory()->create()->id;
    }

    private function userWithRoles(string ...$slugs): User
    {
        $user = User::factory()->create(['is_active' => true]);

        foreach ($slugs as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        return $user->fresh();
    }

    private function partner(string $principal = '1000.00', array $roles = ['arbitrage-partner'], array $profile = []): User
    {
        $user = $this->userWithRoles(...$roles);

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        if (bccomp($principal, '0', 2) > 0) {
            ArbitragePrincipalEntry::query()->create([
                'user_id' => $user->id,
                'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
                'amount' => $principal,
                'effective_after' => '2025-12-31',
            ]);
        }

        return $user;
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

    private function closeDays(int $storeId, int $days = 6): void
    {
        for ($i = 0; $i < $days; $i++) {
            $this->record($storeId, Carbon::parse('2026-01-05')->addDays($i)->toDateString());
        }
    }

    // ---- pools page ----

    public function test_guests_are_redirected_partners_are_forbidden_and_admin_can_view(): void
    {
        $this->get(route('arbitrage.pools.index'))->assertRedirect(route('login'));

        $this->actingAs($this->partner())->get(route('arbitrage.pools.index'))->assertForbidden();

        $this->actingAs($this->userWithRoles('admin'))
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('Arbitrage weekly pool');
    }

    public function test_an_incomplete_cycle_shows_progress_and_no_finalize_button(): void
    {
        $this->closeDays($this->store('A'), 3);

        $this->actingAs($this->userWithRoles('finance'))
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('3 of 6 business days')
            ->assertDontSee('Finalize pool');
    }

    public function test_a_ready_cycle_shows_the_preview_and_the_totals(): void
    {
        $this->closeDays($this->store('A'));
        $first = $this->partner('1000.00');
        $this->partner('2000.00');

        $this->actingAs($this->userWithRoles('finance'))
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('Cycle #1 preview')
            ->assertSee('05 Jan 2026')
            ->assertSee('10 Jan 2026')
            ->assertSee($first->name)
            ->assertSee('₦3,000.00')
            ->assertSee('Finalize pool');
    }

    public function test_admin_sees_the_preview_without_the_finalize_button(): void
    {
        $this->closeDays($this->store('A'));
        $this->partner();

        $this->actingAs($this->userWithRoles('admin'))
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('Cycle #1 preview')
            ->assertDontSee('Finalize pool');
    }

    public function test_a_finance_user_with_principal_in_the_cycle_is_told_they_cannot_finalize(): void
    {
        $this->closeDays($this->store('A'));
        $financePartner = $this->partner('1000.00', ['finance', 'arbitrage-partner']);
        $this->partner('2000.00');

        $this->actingAs($financePartner)
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('You hold principal in this cycle')
            ->assertDontSee('Finalize pool');
    }

    public function test_an_open_store_day_puts_the_cycle_on_hold(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeDays($a);
        $this->record($b, '2026-01-08', false);
        $this->partner();

        $finance = $this->userWithRoles('finance');

        $this->actingAs($finance)
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('This cycle is on hold')
            ->assertSee('Store B')
            ->assertDontSee('Finalize pool');

        $this->actingAs($finance)
            ->post(route('arbitrage.pools.finalize'))
            ->assertSessionHasErrors('cycle');

        $this->assertSame(0, ArbitragePool::query()->count());
    }

    public function test_finance_finalizes_and_the_cycle_moves_to_the_history(): void
    {
        $this->closeDays($this->store('A'));
        $this->partner();
        $finance = $this->userWithRoles('finance');

        $this->actingAs($finance)
            ->post(route('arbitrage.pools.finalize'))
            ->assertRedirect(route('arbitrage.pools.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ArbitragePool::query()->count());

        $this->actingAs($finance)
            ->get(route('arbitrage.pools.index'))
            ->assertOk()
            ->assertSee('Finalized cycles')
            ->assertSee('#1')
            ->assertSee($finance->name);

        $this->actingAs($finance)
            ->post(route('arbitrage.pools.finalize'))
            ->assertSessionHasErrors('cycle');

        $this->assertSame(1, ArbitragePool::query()->count());
    }

    public function test_admin_and_partners_cannot_finalize(): void
    {
        $this->closeDays($this->store('A'));
        $this->partner();

        $this->actingAs($this->userWithRoles('admin'))->post(route('arbitrage.pools.finalize'))->assertForbidden();
        $this->actingAs($this->partner('0.00'))->post(route('arbitrage.pools.finalize'))->assertForbidden();

        $this->assertSame(0, ArbitragePool::query()->count());
    }

    // ---- partners page ----

    public function test_the_partner_list_is_for_people_who_can_view_arbitrage(): void
    {
        $partner = $this->partner('5000.00');

        $this->actingAs($partner)->get(route('arbitrage.partners.index'))->assertForbidden();

        $this->actingAs($this->userWithRoles('finance'))
            ->get(route('arbitrage.partners.index'))
            ->assertOk()
            ->assertSee($partner->name)
            ->assertSee('₦5,000.00');
    }

    public function test_only_managers_see_the_record_a_deposit_form(): void
    {
        $this->partner();

        $this->actingAs($this->userWithRoles('admin'))
            ->get(route('arbitrage.partners.index'))
            ->assertSee('Record a deposit');

        $this->actingAs($this->userWithRoles('finance'))
            ->get(route('arbitrage.partners.index'))
            ->assertDontSee('Record a deposit');
    }

    public function test_an_admin_records_a_deposit_on_a_partners_behalf(): void
    {
        $partner = $this->partner();
        $admin = $this->userWithRoles('admin');
        $profile = ArbitragePartner::query()->where('user_id', $partner->id)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('arbitrage.partners.deposits.store', $profile), [
                'amount' => '25000',
                'method' => 'bank_transfer',
                'reference' => 'TRX-ADM',
                'proof' => UploadedFile::fake()->image('proof.jpg'),
            ])
            ->assertRedirect(route('arbitrage.partners.index'))
            ->assertSessionHasNoErrors();

        $deposit = ArbitrageDeposit::query()->sole();
        $this->assertSame($partner->id, $deposit->user_id);
        $this->assertSame($admin->id, $deposit->submitted_by);
        $this->assertSame('pending', $deposit->status);
    }

    public function test_finance_cannot_record_a_deposit_for_someone_else(): void
    {
        $partner = $this->partner();
        $profile = ArbitragePartner::query()->where('user_id', $partner->id)->firstOrFail();

        $this->actingAs($this->userWithRoles('finance'))
            ->post(route('arbitrage.partners.deposits.store', $profile), [
                'amount' => '25000',
                'method' => 'cash',
            ])
            ->assertForbidden();

        $this->assertSame(0, ArbitrageDeposit::query()->count());
    }

    public function test_recording_is_refused_until_the_partner_has_accepted_the_terms(): void
    {
        $partner = $this->partner('0.00', ['arbitrage-partner'], ['terms_version' => null, 'terms_accepted_at' => null]);
        $profile = ArbitragePartner::query()->where('user_id', $partner->id)->firstOrFail();

        $this->actingAs($this->userWithRoles('admin'))
            ->post(route('arbitrage.partners.deposits.store', $profile), [
                'amount' => '25000',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('terms');

        $this->assertSame(0, ArbitrageDeposit::query()->count());
    }

    public function test_nobody_records_a_deposit_for_their_own_account_through_this_page(): void
    {
        $adminPartner = $this->partner('0.00', ['admin', 'arbitrage-partner']);
        $profile = ArbitragePartner::query()->where('user_id', $adminPartner->id)->firstOrFail();

        $this->actingAs($adminPartner)
            ->post(route('arbitrage.partners.deposits.store', $profile), [
                'amount' => '25000',
                'method' => 'cash',
            ])
            ->assertForbidden();

        $this->assertSame(0, ArbitrageDeposit::query()->count());
    }
}
