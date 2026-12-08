<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\InitializeArbitragePaystackDeposit;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageKycPaystackGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        config(['services.paystack.secret_key' => 'sk_test_x', 'services.paystack.base_url' => 'https://api.paystack.co']);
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

    private function fakePaystack(): void
    {
        Http::fake(['*' => Http::response(['status' => true, 'data' => [
            'authorization_url' => 'https://checkout.paystack.com/abc', 'access_code' => 'abc',
        ]], 200)]);
    }

    public function test_without_kyc_nothing_is_created_and_paystack_is_not_called(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);
        Http::fake();
        $p = $this->partner();

        try {
            app(InitializeArbitragePaystackDeposit::class)->execute($p, ['amount' => '10000']);
            $this->fail('Should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kyc', $e->errors());
        }

        $this->assertSame(0, ArbitrageDeposit::count());
        Http::assertNothingSent();
    }

    public function test_an_existing_awaiting_link_cannot_be_reused_without_kyc(): void
    {
        $p = $this->partner();
        $this->fakePaystack();
        $first = app(InitializeArbitragePaystackDeposit::class)->execute($p, ['amount' => '10000']);
        $this->assertNotNull($first->authorization_url);

        config(['arbitrage.kyc.required_for_deposits' => true]);
        $this->expectException(ValidationException::class);
        app(InitializeArbitragePaystackDeposit::class)->execute($p, ['amount' => '10000']);
    }

    public function test_with_approved_kyc_the_payment_starts(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);
        $p = $this->partner();
        $this->approve($p);
        $this->fakePaystack();

        $d = app(InitializeArbitragePaystackDeposit::class)->execute($p, ['amount' => '10000']);
        $this->assertSame('https://checkout.paystack.com/abc', $d->authorization_url);
    }

    public function test_with_the_gate_off_it_works_as_before(): void
    {
        $p = $this->partner();
        $this->fakePaystack();

        $this->assertSame(1, ArbitrageDeposit::where('id', app(InitializeArbitragePaystackDeposit::class)->execute($p, ['amount' => '10000'])->id)->count());
    }
}
