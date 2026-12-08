<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\SubmitArbitrageDeposit;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\StaffWalletEntry;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArbitrageHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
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

    private function partner(array $profile = []): User
    {
        $user = $this->userWithRoles('arbitrage-partner');

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        return $user;
    }

    private function deposit(User $partner, string $reference = 'TRX-1', string $amount = '50000.00'): ArbitrageDeposit
    {
        return (new SubmitArbitrageDeposit())->execute($partner, $partner, [
            'amount' => $amount,
            'method' => 'bank_transfer',
            'reference' => $reference,
            'proof' => UploadedFile::fake()->image('proof.jpg'),
        ]);
    }

    public function test_guests_are_redirected_and_non_partners_are_forbidden(): void
    {
        $this->get(route('arbitrage.partner.show'))->assertRedirect(route('login'));

        $finance = $this->userWithRoles('finance');
        $this->actingAs($finance)->get(route('arbitrage.partner.show'))->assertForbidden();
    }

    public function test_a_partner_sees_the_page_and_the_deposit_form_after_accepting_terms(): void
    {
        $partner = $this->partner();

        $this->actingAs($partner)
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('Arbitrage partnership')
            ->assertSee('Pay with Paystack')
            ->assertDontSee('Declare a deposit')
            ->assertSee('Reinvest earnings');
    }

    public function test_the_deposit_form_is_hidden_until_the_terms_are_accepted(): void
    {
        $partner = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);

        $this->actingAs($partner)
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('Accept the terms to continue')
            ->assertDontSee('Declare a deposit');
    }

    public function test_a_user_with_the_role_but_no_profile_sees_a_notice(): void
    {
        $user = $this->userWithRoles('arbitrage-partner');

        $this->actingAs($user)
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('no partner profile yet');
    }

    public function test_accepting_the_terms_records_the_version(): void
    {
        $partner = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);

        $this->actingAs($partner)
            ->post(route('arbitrage.partner.terms'))
            ->assertRedirect(route('arbitrage.partner.show'))
            ->assertSessionHasNoErrors();

        $this->assertSame(config('arbitrage.terms_version'), ArbitragePartner::query()->where('user_id', $partner->id)->value('terms_version'));
    }

    public function test_a_partner_declares_a_deposit_through_the_form(): void
    {
        config(['arbitrage.manual_deposits_enabled' => true]);
        $partner = $this->partner();

        $this->actingAs($partner)
            ->post(route('arbitrage.partner.deposits.store'), [
                'amount' => '50000',
                'method' => 'bank_transfer',
                'reference' => 'TRX-77',
                'proof' => UploadedFile::fake()->image('proof.jpg'),
            ])
            ->assertRedirect(route('arbitrage.partner.show'))
            ->assertSessionHasNoErrors();

        $deposit = ArbitrageDeposit::query()->where('user_id', $partner->id)->sole();
        $this->assertSame('pending', $deposit->status);
        $this->assertSame('TRX-77', $deposit->reference);
        Storage::disk('local')->assertExists($deposit->proof_path);
    }

    public function test_declaring_without_accepting_the_terms_is_refused(): void
    {
        config(['arbitrage.manual_deposits_enabled' => true]);
        $partner = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);

        $this->actingAs($partner)
            ->from(route('arbitrage.partner.show'))
            ->post(route('arbitrage.partner.deposits.store'), [
                'amount' => '50000',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('terms');

        $this->assertSame(0, ArbitrageDeposit::query()->count());
    }

    public function test_a_direct_post_is_refused_while_manual_deposits_are_off(): void
    {
        $partner = $this->partner();

        $this->actingAs($partner)
            ->from(route('arbitrage.partner.show'))
            ->post(route('arbitrage.partner.deposits.store'), [
                'amount' => '50000',
                'method' => 'cash',
            ])
            ->assertRedirect(route('arbitrage.partner.show'))
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, ArbitrageDeposit::query()->count());
    }

    public function test_the_declare_card_shows_when_manual_deposits_are_on(): void
    {
        config(['arbitrage.manual_deposits_enabled' => true]);

        $this->actingAs($this->partner())
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('Declare a deposit');
    }

    public function test_a_partner_reinvests_earnings_through_the_form(): void
    {
        $partner = $this->partner();

        StaffWalletEntry::query()->create([
            'user_id' => $partner->id,
            'type' => StaffWalletEntry::TYPE_PARTNER_PROFIT,
            'amount' => '5000.00',
            'reason' => 'Test credit',
        ]);

        $this->actingAs($partner)
            ->post(route('arbitrage.partner.reinvest'), ['amount' => '2000'])
            ->assertRedirect(route('arbitrage.partner.show'))
            ->assertSessionHasNoErrors();

        $this->assertSame('3000.00', StaffWalletEntry::balanceFor($partner));
        $this->assertSame(1, ArbitragePrincipalEntry::query()->where('user_id', $partner->id)->count());
    }

    public function test_a_partner_sees_only_their_own_deposits(): void
    {
        $partner = $this->partner();
        $other = $this->partner();

        $this->deposit($partner, 'MINE-REF');
        $this->deposit($other, 'OTHER-REF', '77777.00');

        $page = $this->actingAs($partner)->get(route('arbitrage.partner.show'))->assertOk();

        $page->assertSee('₦50,000.00');
        $page->assertDontSee('₦77,777.00');
    }

    public function test_the_deposit_queue_is_for_people_who_can_view_arbitrage(): void
    {
        $partner = $this->partner();
        $this->deposit($partner);

        $this->actingAs($partner)->get(route('arbitrage.deposits.index'))->assertForbidden();

        $this->actingAs($this->userWithRoles('finance'))
            ->get(route('arbitrage.deposits.index'))
            ->assertOk()
            ->assertSee($partner->name)
            ->assertSee('Confirm');
    }

    public function test_admin_can_view_the_queue_and_confirm(): void
    {
        $partner = $this->partner();
        $deposit = $this->deposit($partner);
        $admin = $this->userWithRoles('admin');

        $this->actingAs($admin)
            ->get(route('arbitrage.deposits.index'))
            ->assertOk()
            ->assertSee('Confirm');

        $this->actingAs($admin)->post(route('arbitrage.deposits.confirm', $deposit))->assertRedirect();

        $this->assertSame('confirmed', $deposit->fresh()->status);
    }

    public function test_finance_confirms_a_deposit_and_principal_is_written(): void
    {
        $partner = $this->partner();
        $deposit = $this->deposit($partner);

        $this->actingAs($this->userWithRoles('finance'))
            ->post(route('arbitrage.deposits.confirm', $deposit))
            ->assertRedirect(route('arbitrage.deposits.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('confirmed', $deposit->fresh()->status);
        $this->assertSame(1, ArbitragePrincipalEntry::query()->where('user_id', $partner->id)->count());
    }

    public function test_rejecting_needs_a_reason_of_ten_characters(): void
    {
        $partner = $this->partner();
        $deposit = $this->deposit($partner);
        $finance = $this->userWithRoles('finance');

        $this->actingAs($finance)
            ->from(route('arbitrage.deposits.index'))
            ->post(route('arbitrage.deposits.reject', $deposit), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending', $deposit->fresh()->status);

        $this->actingAs($finance)
            ->post(route('arbitrage.deposits.reject', $deposit), ['reason' => 'Transfer not found in the bank statement.'])
            ->assertRedirect(route('arbitrage.deposits.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $deposit->fresh()->status);
        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
    }

    public function test_the_proof_is_visible_to_its_owner_and_finance_only(): void
    {
        $partner = $this->partner();
        $other = $this->partner();
        $deposit = $this->deposit($partner);

        $this->actingAs($partner)->get(route('arbitrage.deposits.proof', $deposit))->assertOk();
        $this->actingAs($this->userWithRoles('finance'))->get(route('arbitrage.deposits.proof', $deposit))->assertOk();
        $this->actingAs($other)->get(route('arbitrage.deposits.proof', $deposit))->assertForbidden();
    }
}
