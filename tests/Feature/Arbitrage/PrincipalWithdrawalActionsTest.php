<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\CancelPrincipalWithdrawal;
use App\Actions\Arbitrage\ReinvestArbitrageEarnings;
use App\Actions\Arbitrage\ReleasePrincipalWithdrawal;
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
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PrincipalWithdrawalActionsTest extends TestCase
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

    private function partner(string $principal = '50000.00', string $effective = '2020-01-01', array $profile = []): User
    {
        $user = $this->userWithRoles('arbitrage-partner');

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
                'effective_after' => $effective,
            ]);
        }

        return $user;
    }

    private function refused(callable $fn): void
    {
        try {
            $fn();
        } catch (ValidationException|AuthorizationException) {
            $this->assertTrue(true);

            return;
        }

        $this->fail('Expected the action to be refused.');
    }

    private function mature(ArbitragePrincipalWithdrawal $w): void
    {
        $w->update(['matures_on' => StoreBusinessDay::today()]);
    }

    private function principalTotal(User $u): string
    {
        $t = '0.00';
        foreach (ArbitragePrincipalEntry::query()->where('user_id', $u->id)->pluck('amount') as $a) {
            $t = bcadd($t, (string) $a, 2);
        }

        return $t;
    }

    public function test_a_request_is_open_with_a_maturity_date_thirty_days_out(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '20000');

        $this->assertSame('requested', $w->status);
        $this->assertSame('20000.00', (string) $w->amount);
        $this->assertSame(1, (int) $w->is_open_slot);
        $this->assertSame(
            Carbon::parse(StoreBusinessDay::today())->addDays(30)->toDateString(),
            $w->matures_on->toDateString()
        );
        $this->assertSame('50000.00', $this->principalTotal($p));
    }

    public function test_the_notice_window_comes_from_config(): void
    {
        config(['arbitrage.principal_notice_days' => 10]);
        $w = (new RequestPrincipalWithdrawal())->execute($this->partner(), '5000');

        $this->assertSame(10, $w->daysRemaining());
    }

    public function test_requests_outside_the_rules_are_refused(): void
    {
        $action = new RequestPrincipalWithdrawal();

        $this->refused(fn () => $action->execute($this->partner(), '500'));
        $this->refused(fn () => $action->execute($this->partner(), '50000.01'));
        $this->refused(fn () => $action->execute($this->partner(), 'abc'));
        $this->refused(fn () => $action->execute($this->partner('50000.00', StoreBusinessDay::today()), '5000'));
        $this->refused(fn () => $action->execute($this->partner('0.00'), '5000'));
        $this->refused(fn () => $action->execute($this->partner('50000.00', '2020-01-01', ['terms_accepted_at' => null]), '5000'));
        $this->refused(fn () => $action->execute($this->partner('50000.00', '2020-01-01', ['status' => ArbitragePartner::STATUS_CLOSED]), '5000'));
        $this->refused(fn () => $action->execute($this->userWithRoles('finance'), '5000'));

        $this->assertSame(0, ArbitragePrincipalWithdrawal::query()->count());
    }

    public function test_only_one_open_request_at_a_time(): void
    {
        $p = $this->partner();
        $action = new RequestPrincipalWithdrawal();
        $action->execute($p, '5000');

        $this->refused(fn () => $action->execute($p, '5000'));
        $this->assertSame(1, ArbitragePrincipalWithdrawal::query()->count());
    }

    public function test_the_owner_cancels_and_can_then_request_again(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '5000');

        $cancelled = (new CancelPrincipalWithdrawal())->execute($p, $w, 'Changed my mind');

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertNull($cancelled->is_open_slot);
        $this->assertSame($p->id, $cancelled->cancelled_by);

        (new RequestPrincipalWithdrawal())->execute($p, '6000');
        $this->assertSame(2, ArbitragePrincipalWithdrawal::query()->count());
    }

    public function test_nobody_else_cancels_and_closed_requests_cannot_be_cancelled(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '5000');
        $cancel = new CancelPrincipalWithdrawal();

        $this->refused(fn () => $cancel->execute($this->userWithRoles('finance'), $w));
        $this->refused(fn () => $cancel->execute($this->partner(), $w));

        $cancel->execute($p, $w);
        $this->refused(fn () => $cancel->execute($p, $w));
    }

    public function test_release_before_maturity_is_refused_and_writes_nothing(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '20000');

        $this->refused(fn () => (new ReleasePrincipalWithdrawal())->execute($this->userWithRoles('finance'), $w));

        $this->assertSame('requested', $w->fresh()->status);
        $this->assertSame(0, StaffWalletEntry::query()->count());
        $this->assertSame('50000.00', $this->principalTotal($p));
    }

    public function test_finance_releases_a_matured_request(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '20000');
        $this->mature($w);
        $finance = $this->userWithRoles('finance');

        $result = (new ReleasePrincipalWithdrawal())->execute($finance, $w, 'REL-1');

        $this->assertSame('released', $result['withdrawal']->status);
        $this->assertNull($result['withdrawal']->is_open_slot);
        $this->assertSame('REL-1', $result['withdrawal']->release_reference);
        $this->assertSame('-20000.00', (string) $result['principal_entry']->amount);
        $this->assertSame('release', $result['principal_entry']->type);
        $this->assertSame('principal_release', $result['wallet_entry']->type);
        $this->assertSame('20000.00', (string) $result['wallet_entry']->amount);
        $this->assertSame($result['wallet_entry']->id, $result['principal_entry']->wallet_entry_id);
        $this->assertSame('30000.00', $this->principalTotal($p));
        $this->assertSame('20000.00', StaffWalletEntry::balanceFor($p));
    }

    public function test_release_is_refused_for_the_wrong_people_and_cannot_repeat(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '20000');
        $this->mature($w);
        $release = new ReleasePrincipalWithdrawal();

        $this->refused(fn () => $release->execute($this->userWithRoles('admin'), $w));
        $this->refused(fn () => $release->execute($p, $w));

        $finance = $this->userWithRoles('finance');
        $release->execute($finance, $w);

        $this->refused(fn () => $release->execute($finance, $w));
        $this->assertSame(1, StaffWalletEntry::query()->where('type', 'principal_release')->count());
    }

    public function test_a_finance_user_who_is_also_a_partner_cannot_release_their_own(): void
    {
        $user = $this->userWithRoles('finance', 'arbitrage-partner');
        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ]);
        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => '10000.00',
            'effective_after' => '2020-01-01',
        ]);

        $w = (new RequestPrincipalWithdrawal())->execute($user, '5000');
        $this->mature($w);

        $this->refused(fn () => (new ReleasePrincipalWithdrawal())->execute($user, $w));
    }

    public function test_release_is_refused_if_the_principal_is_no_longer_there(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '50000');
        $this->mature($w);

        ArbitragePrincipalEntry::query()->create([
            'user_id' => $p->id,
            'type' => ArbitragePrincipalEntry::TYPE_RELEASE,
            'amount' => '-10000.00',
            'effective_after' => '2020-02-01',
        ]);

        $this->refused(fn () => (new ReleasePrincipalWithdrawal())->execute($this->userWithRoles('finance'), $w));
        $this->assertSame('requested', $w->fresh()->status);
    }

    public function test_after_a_release_the_remaining_principal_is_the_limit(): void
    {
        $p = $this->partner();
        $request = new RequestPrincipalWithdrawal();
        $w = $request->execute($p, '20000');
        $this->mature($w);
        (new ReleasePrincipalWithdrawal())->execute($this->userWithRoles('finance'), $w);

        $this->refused(fn () => $request->execute($p, '30000.01'));
        $this->assertSame('30000.00', (string) $request->execute($p, '30000')->amount);
    }

    public function test_released_principal_is_not_reinvestable_earnings(): void
    {
        $p = $this->partner();
        $w = (new RequestPrincipalWithdrawal())->execute($p, '20000');
        $this->mature($w);
        (new ReleasePrincipalWithdrawal())->execute($this->userWithRoles('finance'), $w);

        $this->refused(fn () => (new ReinvestArbitrageEarnings())->execute($p, '5000'));
    }
}
