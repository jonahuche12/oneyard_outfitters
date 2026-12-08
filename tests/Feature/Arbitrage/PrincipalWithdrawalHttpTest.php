<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\RequestPrincipalWithdrawal;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\ArbitragePrincipalWithdrawal;
use App\Models\Role;
use App\Models\StaffWalletEntry;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrincipalWithdrawalHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWithRoles(string ...$slugs): User
    {
        $user = User::factory()->create(['is_active' => true]);
        foreach ($slugs as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        return $user->fresh();
    }

    private function partner(string $principal = '50000.00'): User
    {
        $user = $this->userWithRoles('arbitrage-partner');
        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ]);
        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => $principal,
            'effective_after' => '2020-01-01',
        ]);

        return $user;
    }

    private function open(User $p, string $amount = '20000', ?int $daysLeft = null): ArbitragePrincipalWithdrawal
    {
        $w = (new RequestPrincipalWithdrawal())->execute($p, $amount);
        if ($daysLeft !== null) {
            $w->update(['matures_on' => Carbon::parse(StoreBusinessDay::today())->addDays($daysLeft)->toDateString()]);
        }

        return $w->fresh();
    }

    public function test_guests_are_redirected(): void
    {
        $this->get(route('arbitrage.principal.index'))->assertRedirect(route('login'));
    }

    public function test_a_partner_requests_through_the_form(): void
    {
        $p = $this->partner();

        $this->actingAs($p)->get(route('arbitrage.partner.show'))
            ->assertOk()->assertSee('Withdraw principal')->assertSee('Give notice');

        $this->actingAs($p)->post(route('arbitrage.partner.principal.request'), ['amount' => '20000'])
            ->assertRedirect(route('arbitrage.partner.show'));

        $this->assertSame(1, ArbitragePrincipalWithdrawal::query()->where('user_id', $p->id)->count());
    }

    public function test_a_refused_request_comes_back_with_the_error(): void
    {
        $p = $this->partner();

        $this->actingAs($p)->from(route('arbitrage.partner.show'))
            ->post(route('arbitrage.partner.principal.request'), ['amount' => '999999'])
            ->assertRedirect(route('arbitrage.partner.show'))
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, ArbitragePrincipalWithdrawal::query()->count());
    }

    public function test_the_partner_page_shows_the_countdown_and_hides_the_form(): void
    {
        $p = $this->partner();
        $this->open($p, '20000', 12);

        $this->actingAs($p)->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('12 days remaining')
            ->assertSee('Cancel notice')
            ->assertDontSee('>Give notice</button>', false);
    }

    public function test_the_partner_cancels_and_others_cannot(): void
    {
        $p = $this->partner();
        $w = $this->open($p);

        $this->actingAs($this->partner())->post(route('arbitrage.partner.principal.cancel', $w))->assertForbidden();
        $this->assertSame('requested', $w->fresh()->status);

        $this->actingAs($p)->post(route('arbitrage.partner.principal.cancel', $w))
            ->assertRedirect(route('arbitrage.partner.show'));
        $this->assertSame('cancelled', $w->fresh()->status);
    }

    public function test_partners_cannot_see_the_queue(): void
    {
        $this->actingAs($this->partner())->get(route('arbitrage.principal.index'))->assertForbidden();
    }

    public function test_admin_sees_the_countdown_but_no_release_control(): void
    {
        $p = $this->partner();
        $this->open($p, '20000', 5);
        $admin = $this->userWithRoles('admin');

        $this->actingAs($admin)->get(route('arbitrage.principal.index'))
            ->assertOk()
            ->assertSee($p->name)
            ->assertSee('5 days remaining')
            ->assertSee('View only')
            ->assertDontSee('Release ₦');
    }

    public function test_finance_sees_the_release_control_only_when_mature(): void
    {
        $p = $this->partner();
        $w = $this->open($p, '20000', 3);
        $finance = $this->userWithRoles('finance');

        $this->actingAs($finance)->get(route('arbitrage.principal.index'))
            ->assertOk()->assertSee('Not yet releasable')->assertDontSee('Release ₦');

        $w->update(['matures_on' => StoreBusinessDay::today()]);

        $this->actingAs($finance)->get(route('arbitrage.principal.index'))
            ->assertOk()->assertSee('Ready to release')->assertSee('Release ₦20,000.00');
    }

    public function test_finance_releases_and_the_wallet_is_credited(): void
    {
        $p = $this->partner();
        $w = $this->open($p, '20000', 0);
        $finance = $this->userWithRoles('finance');

        $this->actingAs($finance)->post(route('arbitrage.principal.release', $w), ['reference' => 'R1'])
            ->assertRedirect(route('arbitrage.principal.index'));

        $this->assertSame('released', $w->fresh()->status);
        $this->assertSame('20000.00', StaffWalletEntry::balanceFor($p));
    }

    public function test_release_before_maturity_or_by_admin_is_refused(): void
    {
        $p = $this->partner();
        $w = $this->open($p, '20000', 4);

        $this->actingAs($this->userWithRoles('admin'))
            ->post(route('arbitrage.principal.release', $w))->assertForbidden();

        $this->actingAs($this->userWithRoles('finance'))->from(route('arbitrage.principal.index'))
            ->post(route('arbitrage.principal.release', $w))
            ->assertSessionHasErrors('withdrawal');

        $this->assertSame('requested', $w->fresh()->status);
        $this->assertSame(0, StaffWalletEntry::query()->count());
    }

    public function test_the_sidebar_entry_shows_for_admin_not_for_partners(): void
    {
        $this->actingAs($this->userWithRoles('admin'))->get(route('dashboard'))->assertSee('Principal Withdrawals');
        $this->actingAs($this->partner())->get(route('dashboard'))->assertDontSee('Principal Withdrawals');
    }
}
