<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ArbitrageKycPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWithRole(string $slug, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $user->fresh();
    }

    private function submission(User $owner, string $status = 'submitted'): ArbitrageKycSubmission
    {
        return ArbitrageKycSubmission::create([
            'user_id' => $owner->id, 'revision' => 1, 'status' => $status,
            'legal_name' => 'Ada Obi', 'date_of_birth' => '1990-01-01', 'phone' => '+2348012345678',
            'address' => '1 Test Street',
            'bvn' => '12345678901', 'bvn_hash' => ArbitrageKycSubmission::hashIdentity('12345678901'), 'bvn_last_four' => '8901',
            'nin' => '10987654321', 'nin_hash' => ArbitrageKycSubmission::hashIdentity('10987654321'), 'nin_last_four' => '4321',
            'source_of_funds' => 'Salary', 'next_of_kin_name' => 'Chi Obi', 'next_of_kin_phone' => '+2348000000000',
            'next_of_kin_relationship' => 'Sibling', 'payout_bank_code' => '058', 'payout_account_name' => 'Ada Obi',
            'payout_account_number' => '0123456789', 'payout_last_four' => '6789',
            'id_document_path' => 'kyc/a.jpg', 'selfie_path' => 'kyc/b.jpg',
            'consent_version' => 'draft-1', 'consented_at' => now(), 'submitted_at' => now(),
        ]);
    }

    public function test_seeded_roles_carry_the_review_permission(): void
    {
        foreach (['admin', 'finance', 'super-admin'] as $slug) {
            $this->assertTrue($this->userWithRole($slug)->hasPermission('arbitrage.kyc.review'), $slug);
        }
        $this->assertFalse($this->userWithRole('arbitrage-partner')->hasPermission('arbitrage.kyc.review'));
        $this->assertFalse($this->userWithRole('sales')->hasPermission('arbitrage.kyc.review'));
    }

    public function test_the_policy_is_discovered_by_the_gate(): void
    {
        $partner = $this->userWithRole('arbitrage-partner');
        $finance = $this->userWithRole('finance');
        $row = $this->submission($partner);

        $this->assertTrue(Gate::forUser($finance)->allows('approve', $row));
    }

    public function test_only_partners_submit_their_own(): void
    {
        $this->assertTrue(Gate::forUser($this->userWithRole('arbitrage-partner'))->allows('submitOwn', ArbitrageKycSubmission::class));
        $this->assertFalse(Gate::forUser($this->userWithRole('finance'))->allows('submitOwn', ArbitrageKycSubmission::class));
        $this->assertFalse(Gate::forUser($this->userWithRole('arbitrage-partner', false))->allows('submitOwn', ArbitrageKycSubmission::class));
    }

    public function test_admin_finance_and_super_admin_review_someone_elses_pending_submission(): void
    {
        $row = $this->submission($this->userWithRole('arbitrage-partner'));

        foreach (['admin', 'finance', 'super-admin'] as $slug) {
            $user = $this->userWithRole($slug);
            $this->assertTrue(Gate::forUser($user)->allows('approve', $row), $slug);
            $this->assertTrue(Gate::forUser($user)->allows('reject', $row), $slug);
            $this->assertTrue(Gate::forUser($user)->allows('viewSensitive', $row), $slug);
        }
    }

    public function test_nobody_reviews_or_views_sensitive_data_on_their_own_record(): void
    {
        $finance = $this->userWithRole('finance');
        $row = $this->submission($finance);

        $this->assertFalse(Gate::forUser($finance)->allows('approve', $row));
        $this->assertFalse(Gate::forUser($finance)->allows('reject', $row));
        $this->assertFalse(Gate::forUser($finance)->allows('viewSensitive', $row));
        $this->assertTrue(Gate::forUser($finance)->allows('view', $row));
    }

    public function test_only_pending_submissions_can_be_reviewed(): void
    {
        $finance = $this->userWithRole('finance');
        $owner = $this->userWithRole('arbitrage-partner');

        foreach (['approved', 'rejected'] as $status) {
            $row = $this->submission($owner, $status);
            $this->assertFalse(Gate::forUser($finance)->allows('approve', $row), $status);
            $owner = $this->userWithRole('arbitrage-partner');
        }
    }

    public function test_partners_see_only_their_own_and_never_the_sensitive_view(): void
    {
        $a = $this->userWithRole('arbitrage-partner');
        $b = $this->userWithRole('arbitrage-partner');
        $row = $this->submission($a);

        $this->assertTrue(Gate::forUser($a)->allows('view', $row));
        $this->assertFalse(Gate::forUser($b)->allows('view', $row));
        $this->assertFalse(Gate::forUser($a)->allows('viewSensitive', $row));
        $this->assertFalse(Gate::forUser($a)->allows('approve', $row));
    }

    public function test_inactive_reviewers_are_refused_and_the_queue_needs_the_permission(): void
    {
        $row = $this->submission($this->userWithRole('arbitrage-partner'));
        $inactive = $this->userWithRole('finance', false);

        $this->assertFalse(Gate::forUser($inactive)->allows('approve', $row));
        $this->assertFalse(Gate::forUser($inactive)->allows('viewAny', ArbitrageKycSubmission::class));
        $this->assertFalse(Gate::forUser($this->userWithRole('sales'))->allows('viewAny', ArbitrageKycSubmission::class));
        $this->assertTrue(Gate::forUser($this->userWithRole('admin'))->allows('viewAny', ArbitrageKycSubmission::class));
    }
}
