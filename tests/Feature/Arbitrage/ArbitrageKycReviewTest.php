<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\ApproveArbitrageKyc;
use App\Actions\Arbitrage\RecordArbitrageKycView;
use App\Actions\Arbitrage\RejectArbitrageKyc;
use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitrageKycView;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageKycReviewTest extends TestCase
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

    private function submission(User $owner, string $bvn = '12345678901', string $nin = '10987654321', string $status = 'submitted'): ArbitrageKycSubmission
    {
        return ArbitrageKycSubmission::create([
            'user_id' => $owner->id, 'revision' => 1, 'status' => $status,
            'legal_name' => 'Ada Obi', 'date_of_birth' => '1990-01-01', 'phone' => '+2348012345678',
            'address' => '1 Test Street',
            'bvn' => $bvn, 'bvn_hash' => ArbitrageKycSubmission::hashIdentity($bvn), 'bvn_last_four' => substr($bvn, -4),
            'nin' => $nin, 'nin_hash' => ArbitrageKycSubmission::hashIdentity($nin), 'nin_last_four' => substr($nin, -4),
            'source_of_funds' => 'Salary', 'next_of_kin_name' => 'Chi Obi', 'next_of_kin_phone' => '+2348000000000',
            'next_of_kin_relationship' => 'Sibling', 'payout_bank_code' => '058', 'payout_account_name' => 'Ada Obi',
            'payout_account_number' => '0123456789', 'payout_last_four' => '6789',
            'id_document_path' => 'kyc/a.jpg', 'selfie_path' => 'kyc/b.jpg',
            'consent_version' => 'draft-1', 'consented_at' => now(), 'submitted_at' => now(),
        ]);
    }

    private function viewBoth(User $reviewer, ArbitrageKycSubmission $row): void
    {
        $view = app(RecordArbitrageKycView::class);
        $view->execute($reviewer, $row, 'identity_numbers', '127.0.0.1');
        $view->execute($reviewer, $row, 'id_document', '127.0.0.1');
    }

    public function test_a_view_is_logged_and_returns_the_data(): void
    {
        $finance = $this->user('finance');
        $row = $this->submission($this->user('arbitrage-partner'));

        $out = app(RecordArbitrageKycView::class)->execute($finance, $row, 'identity_numbers', '10.0.0.1');

        $this->assertSame('12345678901', $out['bvn']);
        $this->assertSame('10987654321', $out['nin']);
        $log = ArbitrageKycView::query()->sole();
        $this->assertSame($finance->id, $log->viewed_by);
        $this->assertSame('identity_numbers', $log->what);
        $this->assertSame('10.0.0.1', $log->ip);

        $doc = app(RecordArbitrageKycView::class)->execute($finance, $row, 'id_document');
        $this->assertArrayHasKey('path', $doc);
        $this->assertSame(2, ArbitrageKycView::count());
    }

    public function test_views_are_refused_for_the_owner_and_for_non_reviewers_and_log_nothing(): void
    {
        $owner = $this->user('arbitrage-partner');
        $row = $this->submission($owner);

        foreach ([$owner, $this->user('sales'), $this->user('arbitrage-partner')] as $who) {
            try {
                app(RecordArbitrageKycView::class)->execute($who, $row, 'identity_numbers');
                $this->fail('Should be refused.');
            } catch (AuthorizationException) {
            }
        }
        $this->assertSame(0, ArbitrageKycView::count());
    }

    public function test_an_unknown_item_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(RecordArbitrageKycView::class)->execute($this->user('finance'), $this->submission($this->user('arbitrage-partner')), 'everything');
    }

    public function test_approval_needs_the_reviewer_to_have_viewed_numbers_and_document(): void
    {
        $finance = $this->user('finance');
        $row = $this->submission($this->user('arbitrage-partner'));

        try {
            app(ApproveArbitrageKyc::class)->execute($finance, $row);
            $this->fail('Should need views.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('review', $e->errors());
        }

        app(RecordArbitrageKycView::class)->execute($finance, $row, 'identity_numbers');
        $this->expectException(ValidationException::class);
        app(ApproveArbitrageKyc::class)->execute($finance, $row);
    }

    public function test_a_views_by_someone_else_do_not_count(): void
    {
        $a = $this->user('finance');
        $b = $this->user('admin');
        $row = $this->submission($this->user('arbitrage-partner'));
        $this->viewBoth($a, $row);

        $this->expectException(ValidationException::class);
        app(ApproveArbitrageKyc::class)->execute($b, $row);
    }

    public function test_approval_records_the_reviewer_and_takes_the_slot(): void
    {
        $finance = $this->user('finance');
        $row = $this->submission($this->user('arbitrage-partner'));
        $this->viewBoth($finance, $row);

        $done = app(ApproveArbitrageKyc::class)->execute($finance, $row, 'Documents match.');

        $this->assertSame('approved', $done->status);
        $this->assertSame(1, $done->approved_slot);
        $this->assertSame($finance->id, $done->reviewed_by);
        $this->assertSame('Documents match.', $done->review_reason);
    }

    public function test_nobody_approves_their_own_or_a_reviewed_submission(): void
    {
        $finance = $this->user('finance');
        $own = $this->submission($finance);
        $this->expectException(AuthorizationException::class);
        app(ApproveArbitrageKyc::class)->execute($finance, $own);
    }

    public function test_a_reviewed_submission_cannot_be_reviewed_again(): void
    {
        $finance = $this->user('finance');
        $row = $this->submission($this->user('arbitrage-partner'));
        $this->viewBoth($finance, $row);
        app(ApproveArbitrageKyc::class)->execute($finance, $row);

        $this->expectException(AuthorizationException::class);
        app(RejectArbitrageKyc::class)->execute($finance, $row, 'Changed my mind later on.');
    }

    public function test_a_duplicate_identity_is_refused_at_approval_without_naming_anyone(): void
    {
        $finance = $this->user('finance');
        $ownerA = $this->user('arbitrage-partner');
        $a = $this->submission($ownerA);
        $this->viewBoth($finance, $a);
        app(ApproveArbitrageKyc::class)->execute($finance, $a);

        $ownerB = $this->user('arbitrage-partner');
        $b = $this->submission($ownerB, '12345678901', '55555555555');
        $this->viewBoth($finance, $b);

        try {
            app(ApproveArbitrageKyc::class)->execute($finance, $b);
            $this->fail('Duplicate should be refused.');
        } catch (ValidationException $e) {
            $text = json_encode($e->errors());
            $this->assertStringNotContainsString($ownerA->email, $text);
            $this->assertStringNotContainsString('12345678901', $text);
            $this->assertSame('submitted', $b->fresh()->status);
            $this->assertNull($b->fresh()->approved_slot);
        }
    }

    public function test_rejection_needs_a_reason_and_leaves_the_slot_empty(): void
    {
        $finance = $this->user('finance');
        $row = $this->submission($this->user('arbitrage-partner'));

        foreach (['short', str_repeat('x', 501)] as $bad) {
            try {
                app(RejectArbitrageKyc::class)->execute($finance, $row, $bad);
                $this->fail('Reason should be refused.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('reason', $e->errors());
            }
        }

        $done = app(RejectArbitrageKyc::class)->execute($finance, $row, 'The ID photo is unreadable.');
        $this->assertSame('rejected', $done->status);
        $this->assertNull($done->approved_slot);
        $this->assertSame('The ID photo is unreadable.', $done->review_reason);
    }

    public function test_rejection_does_not_need_prior_views_and_is_refused_for_the_owner(): void
    {
        $owner = $this->user('finance');
        $row = $this->submission($owner);

        $this->expectException(AuthorizationException::class);
        app(RejectArbitrageKyc::class)->execute($owner, $row, 'Trying to reject my own.');
    }
}
