<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArbitrageKycDepositNoticeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function partner(): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', 'arbitrage-partner')->firstOrFail()->id);
        ArbitragePartner::create([
            'user_id' => $u->id, 'status' => 'active',
            'terms_version' => (string) config('arbitrage.terms_version'), 'terms_accepted_at' => now(),
        ]);

        return $u->fresh();
    }

    private function kyc(User $u, string $status, ?string $reason = null): void
    {
        ArbitrageKycSubmission::create([
            'user_id' => $u->id, 'revision' => 1, 'status' => $status, 'review_reason' => $reason,
            'approved_slot' => $status === 'approved' ? 1 : null,
            'legal_name' => 'Ada Obi', 'date_of_birth' => '1990-01-01', 'phone' => '+2348012345678', 'address' => 'x',
            'bvn' => '12345678901', 'bvn_hash' => ArbitrageKycSubmission::hashIdentity('12345678901'), 'bvn_last_four' => '8901',
            'nin' => '10987654321', 'nin_hash' => ArbitrageKycSubmission::hashIdentity('10987654321'), 'nin_last_four' => '4321',
            'source_of_funds' => 's', 'next_of_kin_name' => 'k', 'next_of_kin_phone' => '+2348000000000',
            'next_of_kin_relationship' => 'r', 'payout_bank_code' => '058', 'payout_account_name' => 'Ada Obi',
            'payout_account_number' => '0123456789', 'payout_last_four' => '6789',
            'id_document_path' => 'a', 'selfie_path' => 'b',
            'consent_version' => 'draft-1', 'consented_at' => now(), 'submitted_at' => now(),
        ]);
    }

    public function test_with_the_gate_off_both_deposit_cards_show_and_no_notice(): void
    {
        $r = $this->actingAs($this->partner())->get(route('arbitrage.partner.show'));
        $r->assertOk()->assertSee('Pay with Paystack')->assertDontSee('Declare a deposit')->assertDontSee('Verify your identity before depositing');
    }

    public function test_with_the_gate_on_and_no_kyc_the_notice_replaces_the_deposit_cards(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);
        $r = $this->actingAs($this->partner())->get(route('arbitrage.partner.show'));

        $r->assertOk()->assertSee('Verify your identity before depositing')->assertSee('Start verification')
            ->assertDontSee('Pay with Paystack')->assertDontSee('Declare a deposit')
            ->assertDontSee('Reinvest earnings');
    }

    public function test_waiting_and_rejected_states_are_explained(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);

        $a = $this->partner();
        $this->kyc($a, 'submitted');
        $this->actingAs($a)->get(route('arbitrage.partner.show'))->assertSee('waiting for review')->assertDontSee('Declare a deposit');

        $b = $this->partner();
        $this->kyc($b, 'rejected', 'Name does not match.');
        $this->actingAs($b)->get(route('arbitrage.partner.show'))->assertSee('Name does not match.')->assertSee('Resubmit');
    }

    public function test_approved_kyc_shows_the_deposit_cards_again(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);
        $u = $this->partner();
        $this->kyc($u, 'approved');

        $this->actingAs($u)->get(route('arbitrage.partner.show'))
            ->assertSee('Pay with Paystack')->assertDontSee('Declare a deposit')->assertDontSee('Verify your identity before depositing');
    }
}
