<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\SubmitArbitrageKyc;
use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageKycSubmitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RbacSeeder::class);
    }

    private function partner(array $profile = []): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('slug', 'arbitrage-partner')->firstOrFail()->id);
        ArbitragePartner::create(array_merge([
            'user_id' => $user->id,
            'status' => 'active',
            'terms_version' => (string) config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        return $user->fresh();
    }

    private function data(array $over = []): array
    {
        return array_merge([
            'legal_name' => 'Ada Chioma Obi',
            'date_of_birth' => '1990-05-20',
            'phone' => '+234 801 234 5678',
            'address' => '1 Test Street, Lagos',
            'bvn' => '12345678901',
            'nin' => '10987654321',
            'source_of_funds' => 'Salary and savings',
            'next_of_kin_name' => 'Chi Obi',
            'next_of_kin_phone' => '08000000000',
            'next_of_kin_relationship' => 'Brother',
            'id_document' => UploadedFile::fake()->image('id.jpg'),
            'selfie' => UploadedFile::fake()->image('me.png'),
            'consent' => '1',
            'ip' => '127.0.0.1',
        ], $over);
    }

    private function submit(User $user, array $over = []): ArbitrageKycSubmission
    {
        return app(SubmitArbitrageKyc::class)->execute($user, $this->data($over));
    }

    private function expectInvalid(User $user, array $over, string $key): void
    {
        try {
            $this->submit($user, $over);
            $this->fail('Expected a validation error for '.$key);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
            $this->assertSame(0, ArbitrageKycSubmission::count());
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_a_partner_submits_and_sensitive_values_are_protected(): void
    {
        $user = $this->partner();
        $row = $this->submit($user);

        $this->assertSame(1, $row->revision);
        $this->assertSame('submitted', $row->status);
        $this->assertSame('8901', $row->bvn_last_four);
        $this->assertSame('4321', $row->nin_last_four);
        $this->assertSame('+2348012345678', $row->phone);
        $this->assertSame(ArbitrageKycSubmission::hashIdentity('12345678901'), $row->bvn_hash);

        $raw = DB::table('arbitrage_kyc_submissions')->first();
        $this->assertStringNotContainsString('12345678901', $raw->bvn);

        Storage::disk('local')->assertExists($row->id_document_path);
        Storage::disk('local')->assertExists($row->selfie_path);
        $this->assertSame(config('arbitrage.kyc.consent_version'), $row->consent_version);
        $this->assertSame('127.0.0.1', $row->consent_ip);
    }

    public function test_only_active_partner_accounts_may_submit(): void
    {
        $finance = User::factory()->create(['is_active' => true]);
        $finance->roles()->attach(Role::where('slug', 'finance')->firstOrFail()->id);

        $this->expectException(AuthorizationException::class);
        $this->submit($finance->fresh());
    }

    public function test_terms_and_an_active_profile_are_required(): void
    {
        $this->expectInvalid($this->partner(['terms_accepted_at' => null, 'terms_version' => null]), [], 'terms');
        $this->expectInvalid($this->partner(['status' => 'closed']), [], 'partner');
    }

    public function test_one_pending_submission_at_a_time(): void
    {
        $user = $this->partner();
        $this->submit($user);

        try {
            $this->submit($user);
            $this->fail('Second submission should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kyc', $e->errors());
            $this->assertSame(1, ArbitrageKycSubmission::count());
            $this->assertCount(2, Storage::disk('local')->allFiles());
        }
    }

    public function test_an_approved_partner_cannot_resubmit(): void
    {
        $user = $this->partner();
        $row = $this->submit($user);
        $row->update(['status' => 'approved', 'approved_slot' => 1, 'reviewed_by' => User::factory()->create()->id, 'reviewed_at' => now()]);

        $this->expectException(ValidationException::class);
        $this->submit($user);
    }

    public function test_a_rejected_partner_resubmits_as_the_next_revision(): void
    {
        $user = $this->partner();
        $first = $this->submit($user);
        $first->update(['status' => 'rejected', 'reviewed_by' => User::factory()->create()->id, 'reviewed_at' => now(), 'review_reason' => 'Photo unreadable']);

        $second = $this->submit($user);

        $this->assertSame(2, $second->revision);
        $this->assertSame('rejected', $first->fresh()->status);
    }

    public function test_field_rules(): void
    {
        $u = $this->partner();
        $this->expectInvalid($u, ['date_of_birth' => now()->subYears(17)->format('Y-m-d')], 'date_of_birth');
        $this->expectInvalid($u, ['bvn' => '1234'], 'bvn');
        $this->expectInvalid($u, ['nin' => 'abcdefghijk'], 'nin');
        $this->expectInvalid($u, ['consent' => null], 'consent');
        $this->expectInvalid($u, ['phone' => 'abc'], 'phone');
    }

    public function test_the_selfie_must_be_an_image_and_the_id_may_be_a_pdf(): void
    {
        $u = $this->partner();
        $this->expectInvalid($u, ['selfie' => UploadedFile::fake()->create('me.pdf', 50, 'application/pdf')], 'selfie');

        $row = $this->submit($u, ['id_document' => UploadedFile::fake()->create('id.pdf', 50, 'application/pdf')]);
        $this->assertStringEndsWith('.pdf', $row->id_document_path);
    }

    public function test_no_payout_account_is_collected_or_stored(): void
    {
        $u = $this->partner();
        $row = $this->submit($u, [])->fresh();

        $this->assertNull($row->payout_bank_code);
        $this->assertNull($row->payout_account_name);
        $this->assertNull($row->payout_account_number);
        $this->assertNull($row->payout_last_four);
    }

    public function test_an_identity_approved_for_someone_else_is_refused_without_naming_them(): void
    {
        $owner = $this->partner();
        $first = $this->submit($owner);
        $first->update(['status' => 'approved', 'approved_slot' => 1, 'reviewed_by' => User::factory()->create()->id, 'reviewed_at' => now()]);

        $other = $this->partner();

        try {
            $this->submit($other, ['nin' => '55555555555']);
            $this->fail('Duplicate BVN should be refused.');
        } catch (ValidationException $e) {
            $text = json_encode($e->errors());
            $this->assertStringNotContainsString('12345678901', $text);
            $this->assertStringNotContainsString($owner->email, $text);
            $this->assertStringNotContainsString($owner->name, $text);
            $this->assertSame(1, ArbitrageKycSubmission::count());
            $this->assertCount(2, Storage::disk('local')->allFiles());
        }
    }

    public function test_pending_submissions_of_others_do_not_block(): void
    {
        $this->submit($this->partner());
        $row = $this->submit($this->partner());

        $this->assertSame(2, ArbitrageKycSubmission::count());
        $this->assertSame(1, $row->revision);
    }

    public function test_validation_messages_never_contain_the_numbers(): void
    {
        $u = $this->partner();

        try {
            $this->submit($u, ['bvn' => '99999']);
            $this->fail('Expected validation error.');
        } catch (ValidationException $e) {
            $text = json_encode($e->errors());
            $this->assertStringNotContainsString('99999', $text);
            $this->assertStringNotContainsString('77777', $text);
        }
    }
}
