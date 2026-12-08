<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\SubmitArbitrageDeposit;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageKycGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function user(string $slug): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $u->fresh();
    }

    private function partner(): User
    {
        $u = $this->user('arbitrage-partner');
        ArbitragePartner::create([
            'user_id' => $u->id, 'status' => 'active',
            'terms_version' => (string) config('arbitrage.terms_version'), 'terms_accepted_at' => now(),
        ]);

        return $u;
    }

    private function kyc(User $u, string $status): void
    {
        ArbitrageKycSubmission::create([
            'user_id' => $u->id, 'revision' => 1, 'status' => $status,
            'legal_name' => 'Ada Obi', 'date_of_birth' => '1990-01-01', 'phone' => '+2348012345678', 'address' => 'x',
            'bvn' => '12345678901', 'bvn_hash' => ArbitrageKycSubmission::hashIdentity('12345678901'), 'bvn_last_four' => '8901',
            'nin' => '10987654321', 'nin_hash' => ArbitrageKycSubmission::hashIdentity('10987654321'), 'nin_last_four' => '4321',
            'source_of_funds' => 's', 'next_of_kin_name' => 'k', 'next_of_kin_phone' => '+2348000000000',
            'next_of_kin_relationship' => 'r', 'payout_bank_code' => '058', 'payout_account_name' => 'Ada Obi',
            'payout_account_number' => '0123456789', 'payout_last_four' => '6789',
            'id_document_path' => 'a', 'selfie_path' => 'b',
            'consent_version' => 'draft-1', 'consented_at' => now(), 'submitted_at' => now(),
            'approved_slot' => $status === 'approved' ? 1 : null,
        ]);
    }

    private function deposit(User $actor, User $partner): ArbitrageDeposit
    {
        return app(SubmitArbitrageDeposit::class)->execute($actor, $partner, ['amount' => '10000.00', 'method' => 'cash']);
    }

    public function test_the_gate_is_off_by_default_so_deposits_work_without_kyc(): void
    {
        $p = $this->partner();
        $this->assertSame('10000.00', $this->deposit($p, $p)->amount);
    }

    public function test_with_the_gate_on_a_partner_without_kyc_is_refused(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);
        $p = $this->partner();

        try {
            $this->deposit($p, $p);
            $this->fail('Should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kyc', $e->errors());
            $this->assertSame(0, ArbitrageDeposit::count());
        }
    }

    public function test_submitted_and_rejected_kyc_do_not_unlock_deposits(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);

        foreach (['submitted', 'rejected'] as $status) {
            $p = $this->partner();
            $this->kyc($p, $status);
            try {
                $this->deposit($p, $p);
                $this->fail($status.' should not unlock.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('kyc', $e->errors());
            }
        }
    }

    public function test_approved_kyc_unlocks_deposits(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);
        $p = $this->partner();
        $this->kyc($p, 'approved');

        $this->assertSame(1, ArbitrageDeposit::where('id', $this->deposit($p, $p)->id)->count());
    }

    public function test_a_manager_cannot_record_a_deposit_for_an_unverified_partner(): void
    {
        config(['arbitrage.kyc.required_for_deposits' => true]);
        $admin = $this->user('admin');
        $p = $this->partner();

        try {
            $this->deposit($admin, $p);
            $this->fail('Should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kyc', $e->errors());
        }

        $this->kyc($p, 'approved');
        $this->assertSame($p->id, $this->deposit($admin, $p)->user_id);
    }
}
