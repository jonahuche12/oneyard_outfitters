<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitrageKycView;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArbitrageKycReviewHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::disk('local')->put('kyc/id.jpg', 'fake-image');
        Storage::disk('local')->put('kyc/selfie.png', 'fake-image');
        $this->seed(RbacSeeder::class);
    }

    private function user(string $slug): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $u->fresh();
    }

    private function row(User $owner, string $status = 'submitted'): ArbitrageKycSubmission
    {
        return ArbitrageKycSubmission::create([
            'user_id' => $owner->id, 'revision' => 1, 'status' => $status,
            'legal_name' => 'Ada Obi', 'date_of_birth' => '1990-01-01', 'phone' => '+2348012345678', 'address' => '1 Test Street',
            'bvn' => '12345678901', 'bvn_hash' => ArbitrageKycSubmission::hashIdentity('12345678901'), 'bvn_last_four' => '8901',
            'nin' => '10987654321', 'nin_hash' => ArbitrageKycSubmission::hashIdentity('10987654321'), 'nin_last_four' => '4321',
            'source_of_funds' => 'Salary', 'next_of_kin_name' => 'Chi Obi', 'next_of_kin_phone' => '+2348000000000',
            'next_of_kin_relationship' => 'Sibling', 'payout_bank_code' => '058', 'payout_account_name' => 'Ada Obi',
            'payout_account_number' => '0123456789', 'payout_last_four' => '6789',
            'id_document_path' => 'kyc/id.jpg', 'selfie_path' => 'kyc/selfie.png',
            'consent_version' => 'draft-1', 'consented_at' => now(), 'submitted_at' => now(),
        ]);
    }

    public function test_guests_partners_and_other_staff_are_kept_out(): void
    {
        $row = $this->row($this->user('arbitrage-partner'));

        $this->get(route('arbitrage.kyc.index'))->assertRedirect(route('login'));
        foreach (['arbitrage-partner', 'sales'] as $slug) {
            $u = $this->user($slug);
            $this->actingAs($u)->get(route('arbitrage.kyc.index'))->assertForbidden();
            $this->actingAs($u)->post(route('arbitrage.kyc.reveal', [$row, 'identity_numbers']))->assertForbidden();
            $this->actingAs($u)->get(route('arbitrage.kyc.file', [$row, 'id_document']))->assertForbidden();
        }
        $this->assertSame(0, ArbitrageKycView::count());
    }

    public function test_the_queue_and_detail_page_show_only_masked_values(): void
    {
        $this->row($this->user('arbitrage-partner'));
        $finance = $this->user('finance');

        $this->actingAs($finance)->get(route('arbitrage.kyc.index'))
            ->assertOk()->assertSee('Ada Obi')->assertSee('BVN ending 8901')->assertDontSee('12345678901')
            ->assertSee('KYC Reviews');

        $row = ArbitrageKycSubmission::first();
        $r = $this->actingAs($finance)->get(route('arbitrage.kyc.show', $row));
        $r->assertOk()->assertDontSee('12345678901')->assertDontSee('0123456789')->assertDontSee('10987654321');
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
    }

    public function test_revealing_logs_first_and_shows_the_numbers_without_storing_them(): void
    {
        $row = $this->row($this->user('arbitrage-partner'));
        $finance = $this->user('finance');

        $r = $this->actingAs($finance)->post(route('arbitrage.kyc.reveal', [$row, 'identity_numbers']));

        $r->assertOk()->assertSee('12345678901')->assertSee('10987654321');
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $log = ArbitrageKycView::query()->sole();
        $this->assertSame([$finance->id, 'identity_numbers'], [$log->viewed_by, $log->what]);
        $r->assertSessionMissing('bvn');

        $this->actingAs($finance)->post(route('arbitrage.kyc.reveal', [$row, 'payout_account']))->assertNotFound();
        $this->assertSame(1, ArbitrageKycView::count());
    }

    public function test_the_owner_cannot_reveal_or_open_files_of_their_own_record(): void
    {
        $finance = $this->user('finance');
        $row = $this->row($finance);

        $this->actingAs($finance)->post(route('arbitrage.kyc.reveal', [$row, 'identity_numbers']))->assertForbidden();
        $this->actingAs($finance)->get(route('arbitrage.kyc.file', [$row, 'selfie']))->assertForbidden();
        $this->assertSame(0, ArbitrageKycView::count());
    }

    public function test_unknown_reveal_and_file_names_are_not_found(): void
    {
        $row = $this->row($this->user('arbitrage-partner'));
        $finance = $this->user('finance');

        $this->actingAs($finance)->post("/arbitrage/kyc/{$row->id}/reveal/everything")->assertNotFound();
        $this->actingAs($finance)->get("/arbitrage/kyc/{$row->id}/file/passwd")->assertNotFound();
    }

    public function test_files_are_logged_and_streamed_with_safe_headers(): void
    {
        $row = $this->row($this->user('arbitrage-partner'));
        $finance = $this->user('finance');

        $r = $this->actingAs($finance)->get(route('arbitrage.kyc.file', [$row, 'id_document']));

        $r->assertOk();
        $this->assertSame('image/jpeg', $r->headers->get('Content-Type'));
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertSame('id_document', ArbitrageKycView::query()->sole()->what);
    }

    public function test_approval_needs_the_numbers_and_id_to_have_been_opened(): void
    {
        $row = $this->row($this->user('arbitrage-partner'));
        $finance = $this->user('finance');

        $this->actingAs($finance)->post(route('arbitrage.kyc.approve', $row))->assertSessionHasErrors('review');
        $this->assertSame('submitted', $row->fresh()->status);

        $this->actingAs($finance)->post(route('arbitrage.kyc.reveal', [$row, 'identity_numbers']));
        $this->actingAs($finance)->get(route('arbitrage.kyc.file', [$row, 'id_document']));

        $this->actingAs($finance)->post(route('arbitrage.kyc.approve', $row), ['note' => 'Matches.'])
            ->assertRedirect(route('arbitrage.kyc.index'));
        $this->assertSame('approved', $row->fresh()->status);
    }

    public function test_the_approve_button_is_disabled_until_both_items_were_opened(): void
    {
        $row = $this->row($this->user('arbitrage-partner'));
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('arbitrage.kyc.show', $row))->assertSee('Open the full numbers and the ID document first.');
    }

    public function test_rejection_needs_a_reason_and_lets_the_partner_resubmit(): void
    {
        $row = $this->row($this->user('arbitrage-partner'));
        $finance = $this->user('finance');

        $this->actingAs($finance)->post(route('arbitrage.kyc.reject', $row), ['reason' => 'short'])->assertSessionHasErrors('reason');
        $this->actingAs($finance)->post(route('arbitrage.kyc.reject', $row), ['reason' => 'The ID photo is unreadable.'])
            ->assertRedirect(route('arbitrage.kyc.index'));

        $this->assertSame('rejected', $row->fresh()->status);
        $this->assertNull($row->fresh()->approved_slot);
    }

    public function test_the_sidebar_entry_is_for_reviewers_only(): void
    {
        $this->actingAs($this->user('admin'))->get(route('arbitrage.kyc.index'))->assertSee('KYC Reviews');
        $this->actingAs($this->user('sales'))->get(route('dashboard'))->assertDontSee('KYC Reviews');
    }
}
