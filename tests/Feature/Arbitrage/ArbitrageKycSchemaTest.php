<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitrageKycView;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class ArbitrageKycSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function submission(User $user, int $revision = 1, array $over = []): ArbitrageKycSubmission
    {
        return ArbitrageKycSubmission::create(array_merge([
            'user_id' => $user->id,
            'revision' => $revision,
            'status' => 'submitted',
            'legal_name' => 'Ada Obi',
            'date_of_birth' => '1990-01-01',
            'phone' => '+2348012345678',
            'address' => '1 Test Street',
            'bvn' => '12345678901',
            'bvn_hash' => ArbitrageKycSubmission::hashIdentity('12345678901'),
            'bvn_last_four' => '8901',
            'nin' => '10987654321',
            'nin_hash' => ArbitrageKycSubmission::hashIdentity('10987654321'),
            'nin_last_four' => '4321',
            'source_of_funds' => 'Salary',
            'next_of_kin_name' => 'Chi Obi',
            'next_of_kin_phone' => '+2348000000000',
            'next_of_kin_relationship' => 'Sibling',
            'payout_bank_code' => '058',
            'payout_account_name' => 'Ada Obi',
            'payout_account_number' => '0123456789',
            'payout_last_four' => '6789',
            'id_document_path' => 'kyc/a.jpg',
            'selfie_path' => 'kyc/b.jpg',
            'consent_version' => 'draft-1',
            'consented_at' => now(),
            'consent_ip' => '127.0.0.1',
            'submitted_at' => now(),
        ], $over));
    }

    public function test_sensitive_values_are_encrypted_at_rest_and_hidden(): void
    {
        $row = $this->submission(User::factory()->create());

        $raw = DB::table('arbitrage_kyc_submissions')->where('id', $row->id)->first();
        $this->assertStringNotContainsString('12345678901', $raw->bvn);
        $this->assertStringNotContainsString('10987654321', $raw->nin);
        $this->assertStringNotContainsString('0123456789', $raw->payout_account_number);

        $this->assertSame('12345678901', $row->fresh()->bvn);
        $this->assertArrayNotHasKey('bvn', $row->fresh()->toArray());
        $this->assertArrayNotHasKey('nin', $row->fresh()->toArray());
    }

    public function test_revision_is_unique_per_user(): void
    {
        $user = User::factory()->create();
        $this->submission($user, 1);

        $this->expectException(QueryException::class);
        $this->submission($user, 1);
    }

    public function test_hash_ignores_spaces_and_is_stable(): void
    {
        $this->assertSame(
            ArbitrageKycSubmission::hashIdentity('1234 5678 901'),
            ArbitrageKycSubmission::hashIdentity('12345678901')
        );
    }

    public function test_one_approved_owner_per_bvn(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->submission($a, 1, ['status' => 'approved', 'approved_slot' => 1]);

        $this->expectException(QueryException::class);
        $this->submission($b, 1, [
            'status' => 'approved',
            'approved_slot' => 1,
            'nin' => '22222222222',
            'nin_hash' => ArbitrageKycSubmission::hashIdentity('22222222222'),
        ]);
    }

    public function test_pending_submissions_may_share_a_bvn(): void
    {
        $this->submission(User::factory()->create(), 1);
        $this->submission(User::factory()->create(), 1);

        $this->assertSame(2, ArbitrageKycSubmission::count());
    }

    public function test_review_fields_change_once_and_nothing_else(): void
    {
        $row = $this->submission(User::factory()->create());
        $reviewer = User::factory()->create();

        $row->update([
            'status' => 'rejected',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_reason' => 'The ID photo is unreadable.',
        ]);
        $this->assertSame('rejected', $row->fresh()->status);

        $this->expectException(LogicException::class);
        $row->fresh()->update(['status' => 'approved']);
    }

    public function test_identity_data_cannot_be_edited_or_deleted(): void
    {
        $row = $this->submission(User::factory()->create());

        try {
            $row->update(['legal_name' => 'Someone Else']);
            $this->fail('Edit should be refused.');
        } catch (LogicException) {
            $this->assertSame('Ada Obi', $row->fresh()->legal_name);
        }

        $this->expectException(LogicException::class);
        $row->delete();
    }

    public function test_view_log_is_append_only(): void
    {
        $row = $this->submission(User::factory()->create());

        $log = ArbitrageKycView::create([
            'arbitrage_kyc_submission_id' => $row->id,
            'viewed_by' => User::factory()->create()->id,
            'what' => 'identity_numbers',
            'ip' => '127.0.0.1',
            'viewed_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->update(['what' => 'selfie']);
    }

    public function test_the_gate_is_off_by_default(): void
    {
        $this->assertFalse((bool) config('arbitrage.kyc.required_for_deposits'));
    }
}
