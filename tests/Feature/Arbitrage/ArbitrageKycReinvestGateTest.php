<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\ReinvestArbitrageEarnings;
use App\Actions\Arbitrage\SetAutoReinvestSetting;
use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageKycReinvestGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        config(['arbitrage.kyc.required_for_deposits' => true, 'arbitrage.auto_reinvest_enabled' => true]);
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

    private function approve(User $u): void
    {
        ArbitrageKycSubmission::create([
            'user_id' => $u->id, 'revision' => 1, 'status' => 'approved', 'approved_slot' => 1,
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

    public function test_manual_reinvestment_needs_approved_kyc(): void
    {
        $u = $this->partner();

        try {
            app(ReinvestArbitrageEarnings::class)->execute($u, '1000');
            $this->fail('Should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kyc', $e->errors());
            $this->assertSame(0, ArbitragePrincipalEntry::count());
        }
    }

    public function test_with_approved_kyc_the_gate_no_longer_stops_reinvestment(): void
    {
        $u = $this->partner();
        $this->approve($u);

        try {
            app(ReinvestArbitrageEarnings::class)->execute($u, '1000');
            $this->fail('No earnings, so another rule should refuse.');
        } catch (ValidationException $e) {
            $this->assertArrayNotHasKey('kyc', $e->errors());
        }
    }

    public function test_turning_automatic_reinvestment_on_needs_kyc_but_off_does_not(): void
    {
        $u = $this->partner();

        try {
            app(SetAutoReinvestSetting::class)->execute($u, 50);
            $this->fail('Should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kyc', $e->errors());
        }

        $this->approve($u);
        $this->assertSame(50, app(SetAutoReinvestSetting::class)->execute($u, 50)->auto_reinvest_percent);

        ArbitrageKycSubmission::query()->where('user_id', $u->id)->get()->each(fn ($r) => \DB::table('arbitrage_kyc_submissions')->where('id', $r->id)->update(['status' => 'approved']));
        config(['arbitrage.kyc.required_for_deposits' => true]);
        $this->assertSame(0, app(SetAutoReinvestSetting::class)->execute($u, 0)->auto_reinvest_percent);
    }

    public function test_the_reinvest_card_is_hidden_until_kyc_is_approved(): void
    {
        $u = $this->partner();
        $this->actingAs($u)->get(route('arbitrage.partner.show'))->assertOk()->assertDontSee('Reinvest earnings');

        $this->approve($u);
        $this->actingAs($u)->get(route('arbitrage.partner.show'))->assertSee('Reinvest earnings');
    }

    public function test_the_gate_off_changes_nothing(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => false]);
        $u = $this->partner();

        $this->assertSame(25, app(SetAutoReinvestSetting::class)->execute($u, 25)->auto_reinvest_percent);
        $this->actingAs($u)->get(route('arbitrage.partner.show'))->assertSee('Reinvest earnings');
    }
}
