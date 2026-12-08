<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArbitrageKycPartnerHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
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

    private function payload(array $over = []): array
    {
        return array_merge([
            'legal_name' => 'Ada Chioma Obi', 'date_of_birth' => '1990-05-20', 'phone' => '08012345678',
            'address' => '1 Test Street', 'bvn' => '12345678901', 'nin' => '10987654321',
            'source_of_funds' => 'Salary', 'next_of_kin_name' => 'Chi Obi', 'next_of_kin_phone' => '08000000000',
            'next_of_kin_relationship' => 'Brother',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'selfie' => UploadedFile::fake()->image('me.png'),
            'consent' => '1',
        ], $over);
    }

    private function row(User $u, string $status, ?string $reason = null): ArbitrageKycSubmission
    {
        return ArbitrageKycSubmission::create([
            'user_id' => $u->id, 'revision' => 1, 'status' => $status,
            'approved_slot' => $status === 'approved' ? 1 : null, 'review_reason' => $reason,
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

    public function test_guests_and_non_partners_are_kept_out(): void
    {
        $this->get(route('arbitrage.partner.kyc.create'))->assertRedirect(route('login'));

        $finance = User::factory()->create(['is_active' => true]);
        $finance->roles()->attach(Role::where('slug', 'finance')->firstOrFail()->id);
        $this->actingAs($finance)->get(route('arbitrage.partner.kyc.create'))->assertForbidden();
        $this->actingAs($finance)->post(route('arbitrage.partner.kyc.store'), $this->payload())->assertForbidden();
    }

    public function test_a_partner_sees_the_form_with_no_store_headers_and_no_bank_fields(): void
    {
        $r = $this->actingAs($this->partner())->get(route('arbitrage.partner.kyc.create'));

        $r->assertOk()->assertSee('Identity verification')->assertDontSee('Choose a bank')->assertDontSee('Guaranty Trust Bank');
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
    }

    public function test_a_valid_submission_is_saved_and_redirects(): void
    {
        $u = $this->partner();

        $this->actingAs($u)->post(route('arbitrage.partner.kyc.store'), $this->payload())
            ->assertRedirect(route('arbitrage.partner.show'))
            ->assertSessionHas('status');

        $row = ArbitrageKycSubmission::query()->sole();
        $this->assertSame($u->id, $row->user_id);
        $this->assertNotNull($row->consent_ip);
    }

    public function test_errors_never_send_the_sensitive_values_back(): void
    {
        $u = $this->partner();

        $r = $this->actingAs($u)->post(route('arbitrage.partner.kyc.store'), $this->payload(['legal_name' => '']));

        $r->assertRedirect(route('arbitrage.partner.kyc.create'))->assertSessionHasErrors('legal_name');
        foreach (['bvn', 'nin'] as $key) {
            $r->assertSessionMissing('_old_input.'.$key);
        }
        $r->assertSessionHasInput('phone');
        $this->assertSame(0, ArbitrageKycSubmission::count());

        $page = $this->actingAs($u)->get(route('arbitrage.partner.kyc.create'));
        $page->assertDontSee('12345678901')->assertDontSee('0123456789');
    }

    public function test_the_form_redirects_when_already_submitted_or_approved(): void
    {
        $u = $this->partner();
        $this->row($u, 'submitted');

        $this->actingAs($u)->get(route('arbitrage.partner.kyc.create'))->assertRedirect(route('arbitrage.partner.show'));
    }

    public function test_a_rejected_partner_sees_the_reason_and_can_resubmit(): void
    {
        $u = $this->partner();
        $this->row($u, 'rejected', 'The ID photo is unreadable.');

        $this->actingAs($u)->get(route('arbitrage.partner.kyc.create'))->assertOk()->assertSee('The ID photo is unreadable.');
        $this->actingAs($u)->post(route('arbitrage.partner.kyc.store'), $this->payload())->assertRedirect(route('arbitrage.partner.show'));
        $this->assertSame(2, ArbitrageKycSubmission::max('revision'));
    }

    public function test_the_partner_page_card_shows_each_state_without_full_numbers(): void
    {
        $u = $this->partner();

        $this->actingAs($u)->get(route('arbitrage.partner.show'))->assertOk()->assertSee('Start verification');

        $row = $this->row($u, 'submitted');
        $this->actingAs($u)->get(route('arbitrage.partner.show'))->assertSee('Waiting for review');

        $other = $this->partner();
        $this->row($other, 'approved');
        $this->actingAs($other)->get(route('arbitrage.partner.show'))
            ->assertSee('BVN ending 8901')->assertDontSee('12345678901');

        $rej = $this->partner();
        $this->row($rej, 'rejected', 'Name does not match.');
        $this->actingAs($rej)->get(route('arbitrage.partner.show'))->assertSee('Name does not match.')->assertSee('Resubmit');
    }

    public function test_progress_saves_only_the_allowed_fields_and_never_in_plain_text(): void
    {
        $u = $this->partner();

        $this->actingAs($u)->postJson(route('arbitrage.partner.kyc.draft'), [
            'legal_name' => 'Ada Obi', 'phone' => '+2348012345678',
            'bvn' => '12345678901', 'nin' => '10987654321', 'consent' => '1',
        ])->assertOk()->assertJson(['saved' => true]);

        $raw = $this->app['session.store']->get(\App\Http\Controllers\ArbitrageKycController::DRAFT_KEY);

        $this->assertIsString($raw);
        $this->assertStringNotContainsString('Ada', $raw);

        $stored = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($raw), true);
        $this->assertEqualsCanonicalizing(['legal_name', 'phone'], array_keys($stored['fields']));
    }

    public function test_each_step_adds_to_the_saved_progress(): void
    {
        $u = $this->partner();

        $this->actingAs($u)->postJson(route('arbitrage.partner.kyc.draft'), ['legal_name' => 'Ada Obi'])->assertOk();
        $this->actingAs($u)->postJson(route('arbitrage.partner.kyc.draft'), ['source_of_funds' => 'Salary'])->assertOk();

        $raw = $this->app['session.store']->get(\App\Http\Controllers\ArbitrageKycController::DRAFT_KEY);
        $stored = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($raw), true);

        $this->assertEquals(['legal_name' => 'Ada Obi', 'source_of_funds' => 'Salary'], $stored['fields']);
    }

    public function test_saved_progress_prefills_the_form_and_start_over_clears_it(): void
    {
        $u = $this->partner();

        $this->actingAs($u)->get(route('arbitrage.partner.kyc.create'))
            ->assertOk()
            ->assertSee('data-kyc-draft-url="'.route('arbitrage.partner.kyc.draft').'"', false);

        $this->actingAs($u)->postJson(route('arbitrage.partner.kyc.draft'), [
            'legal_name' => 'Ada Obi', 'phone' => '+2348012345678', 'bvn' => '12345678901',
        ])->assertOk();

        $this->actingAs($u)->get(route('arbitrage.partner.kyc.create'))
            ->assertOk()
            ->assertSee('We restored your saved progress')
            ->assertSee('value="Ada Obi"', false)
            ->assertSee('data-kyc-restored="1"', false)
            ->assertDontSee('12345678901');

        $this->actingAs($u)->delete(route('arbitrage.partner.kyc.draft.clear'))
            ->assertRedirect(route('arbitrage.partner.kyc.create'));

        $this->actingAs($u)->get(route('arbitrage.partner.kyc.create'))
            ->assertOk()
            ->assertDontSee('We restored your saved progress')
            ->assertDontSee('value="Ada Obi"', false);
    }

    public function test_old_progress_expires(): void
    {
        $u = $this->partner();

        $this->actingAs($u)->postJson(route('arbitrage.partner.kyc.draft'), ['legal_name' => 'Ada Obi'])->assertOk();

        $this->travel(121)->minutes();

        $this->actingAs($u)->get(route('arbitrage.partner.kyc.create'))
            ->assertOk()
            ->assertDontSee('We restored your saved progress')
            ->assertDontSee('value="Ada Obi"', false);

        $this->travelBack();
    }

    public function test_progress_cannot_be_saved_by_a_guest_or_a_non_partner(): void
    {
        $this->postJson(route('arbitrage.partner.kyc.draft'), ['legal_name' => 'x'])->assertUnauthorized();

        $finance = \App\Models\User::factory()->create(['is_active' => true]);
        $finance->roles()->attach(\App\Models\Role::where('slug', 'finance')->firstOrFail()->id);

        $this->actingAs($finance)->postJson(route('arbitrage.partner.kyc.draft'), ['legal_name' => 'x'])->assertForbidden();
    }

    public function test_a_successful_submission_clears_the_saved_progress(): void
    {
        $u = $this->partner();

        $this->actingAs($u)->postJson(route('arbitrage.partner.kyc.draft'), ['legal_name' => 'Ada Obi'])->assertOk();
        $this->actingAs($u)->post(route('arbitrage.partner.kyc.store'), $this->payload())
            ->assertRedirect(route('arbitrage.partner.show'));

        $this->assertNull($this->app['session.store']->get(\App\Http\Controllers\ArbitrageKycController::DRAFT_KEY));
    }
}
