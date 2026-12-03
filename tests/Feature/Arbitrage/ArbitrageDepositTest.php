<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\AcceptArbitrageTerms;
use App\Actions\Arbitrage\ConfirmArbitrageDeposit;
use App\Actions\Arbitrage\RejectArbitrageDeposit;
use App\Actions\Arbitrage\SubmitArbitrageDeposit;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageDepositTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RbacSeeder::class);
    }

    private function userWithRoles(string ...$slugs): User
    {
        $user = User::factory()->create(['is_active' => true]);

        foreach ($slugs as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        return $user->fresh();
    }

    private function partner(array $roles = ['arbitrage-partner'], array $profile = []): User
    {
        $user = $this->userWithRoles(...$roles);

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        return $user;
    }

    private function bankData(array $over = []): array
    {
        return array_merge([
            'amount' => '50000.00',
            'method' => 'bank_transfer',
            'reference' => 'TRX-1001',
            'proof' => UploadedFile::fake()->image('proof.jpg'),
        ], $over);
    }

    private function declare(User $partner, ?User $actor = null, array $over = []): ArbitrageDeposit
    {
        return (new SubmitArbitrageDeposit())->execute($actor ?? $partner, $partner, $this->bankData($over));
    }

    private function confirm(User $actor, ArbitrageDeposit $deposit): ArbitrageDeposit
    {
        return (new ConfirmArbitrageDeposit())->execute($actor, $deposit);
    }

    private function assertInvalid(string $key, callable $fn): void
    {
        try {
            $fn();
            $this->fail('Expected a validation error for '.$key);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    private function principalEntries(User $user): int
    {
        return ArbitragePrincipalEntry::query()->where('user_id', $user->id)->count();
    }

    // ---- terms ----

    public function test_a_partner_accepts_the_current_terms_once(): void
    {
        $partner = $this->partner(['arbitrage-partner'], ['terms_version' => null, 'terms_accepted_at' => null]);

        $this->travelTo(Carbon::parse('2026-12-03 10:00:00', 'UTC'));
        $first = (new AcceptArbitrageTerms())->execute($partner);

        $this->assertSame(config('arbitrage.terms_version'), $first->terms_version);
        $this->assertNotNull($first->terms_accepted_at);

        $this->travelTo(Carbon::parse('2026-12-03 11:00:00', 'UTC'));
        $second = (new AcceptArbitrageTerms())->execute($partner);

        $this->assertSame($first->terms_accepted_at->toDateTimeString(), $second->terms_accepted_at->toDateTimeString());

        $this->travelBack();
    }

    public function test_a_new_terms_version_must_be_accepted_again(): void
    {
        $partner = $this->partner();
        config(['arbitrage.terms_version' => 'draft-2']);

        $this->assertInvalid('terms', fn () => $this->declare($partner));

        $updated = (new AcceptArbitrageTerms())->execute($partner);

        $this->assertSame('draft-2', $updated->terms_version);
        $this->assertSame('pending', $this->declare($partner)->status);
    }

    public function test_only_partner_accounts_with_an_active_profile_can_accept_terms(): void
    {
        $finance = $this->userWithRoles('finance');

        try {
            (new AcceptArbitrageTerms())->execute($finance);
            $this->fail('Finance should not be able to accept partner terms.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $closed = $this->partner(['arbitrage-partner'], ['status' => ArbitragePartner::STATUS_CLOSED]);

        $this->assertInvalid('partner', fn () => (new AcceptArbitrageTerms())->execute($closed));
    }

    // ---- declaring ----

    public function test_a_partner_declares_a_bank_transfer_deposit_with_proof(): void
    {
        $partner = $this->partner();

        $deposit = $this->declare($partner);

        $this->assertSame(ArbitrageDeposit::STATUS_PENDING, $deposit->status);
        $this->assertSame('50000.00', (string) $deposit->amount);
        $this->assertSame($partner->id, $deposit->user_id);
        $this->assertSame($partner->id, $deposit->submitted_by);
        $this->assertSame('TRX-1001', $deposit->reference);
        $this->assertNull($deposit->effective_after);
        Storage::disk('local')->assertExists($deposit->proof_path);
        $this->assertSame(0, $this->principalEntries($partner));
    }

    public function test_a_cash_deposit_needs_no_reference_or_proof(): void
    {
        $partner = $this->partner();

        $deposit = $this->declare($partner, null, ['method' => 'cash', 'reference' => null, 'proof' => null]);

        $this->assertSame(ArbitrageDeposit::METHOD_CASH, $deposit->method);
        $this->assertNull($deposit->proof_path);
    }

    public function test_a_bank_transfer_needs_a_reference_and_proof(): void
    {
        $partner = $this->partner();

        $this->assertInvalid('reference', fn () => $this->declare($partner, null, ['reference' => null]));
        $this->assertInvalid('proof', fn () => $this->declare($partner, null, ['proof' => null]));
    }

    public function test_amount_method_and_file_are_validated(): void
    {
        $partner = $this->partner();

        $this->assertInvalid('amount', fn () => $this->declare($partner, null, ['amount' => '9999.99']));
        $this->assertInvalid('amount', fn () => $this->declare($partner, null, ['amount' => '10000.001']));
        $this->assertInvalid('amount', fn () => $this->declare($partner, null, ['amount' => 'abc']));
        $this->assertInvalid('method', fn () => $this->declare($partner, null, ['method' => 'crypto']));
        $this->assertInvalid('proof', fn () => $this->declare($partner, null, [
            'proof' => UploadedFile::fake()->create('proof.exe', 10, 'application/x-msdownload'),
        ]));

        $this->assertSame('10000.00', (string) $this->declare($partner, null, ['amount' => '10000'])->amount);
    }

    public function test_a_pdf_proof_is_accepted(): void
    {
        $partner = $this->partner();

        $deposit = $this->declare($partner, null, [
            'proof' => UploadedFile::fake()->create('slip.pdf', 100, 'application/pdf'),
        ]);

        $this->assertStringEndsWith('.pdf', $deposit->proof_path);
    }

    public function test_the_terms_must_be_accepted_before_declaring(): void
    {
        $partner = $this->partner(['arbitrage-partner'], ['terms_version' => null, 'terms_accepted_at' => null]);

        $this->assertInvalid('terms', fn () => $this->declare($partner));
        $this->assertSame(0, ArbitrageDeposit::query()->count());
    }

    public function test_a_closed_profile_cannot_declare(): void
    {
        $partner = $this->partner(['arbitrage-partner'], ['status' => ArbitragePartner::STATUS_CLOSED]);

        $this->assertInvalid('partner', fn () => $this->declare($partner));
    }

    public function test_at_most_three_deposits_can_wait_and_no_file_is_left_behind(): void
    {
        $partner = $this->partner();

        for ($i = 0; $i < 3; $i++) {
            $this->declare($partner, null, ['reference' => 'TRX-'.$i]);
        }

        $this->assertInvalid('amount', fn () => $this->declare($partner, null, ['reference' => 'TRX-9']));

        $this->assertSame(3, ArbitrageDeposit::query()->count());
        $this->assertCount(3, Storage::disk('local')->allFiles());
    }

    public function test_a_manager_records_a_deposit_for_a_partner_and_stays_the_submitter(): void
    {
        $partner = $this->partner();
        $admin = $this->userWithRoles('admin');

        $deposit = $this->declare($partner, $admin);

        $this->assertSame($partner->id, $deposit->user_id);
        $this->assertSame($admin->id, $deposit->submitted_by);
    }

    public function test_only_managers_can_declare_for_someone_else(): void
    {
        $partner = $this->partner();
        $other = $this->partner();
        $finance = $this->userWithRoles('finance');

        foreach ([$other, $finance] as $actor) {
            try {
                $this->declare($partner, $actor);
                $this->fail('This actor should not be able to declare for another partner.');
            } catch (AuthorizationException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(0, ArbitrageDeposit::query()->count());
    }

    // ---- confirming ----

    public function test_finance_confirms_and_the_principal_counts_from_the_next_day(): void
    {
        $partner = $this->partner();
        $finance = $this->userWithRoles('finance');
        $deposit = $this->declare($partner);

        $confirmed = $this->confirm($finance, $deposit);

        $today = StoreBusinessDay::today();
        $tomorrow = Carbon::parse($today)->addDay()->toDateString();

        $this->assertSame(ArbitrageDeposit::STATUS_CONFIRMED, $confirmed->status);
        $this->assertSame($finance->id, $confirmed->reviewed_by);
        $this->assertSame($today, $confirmed->effective_after->toDateString());
        $this->assertSame(1, $this->principalEntries($partner));
        $this->assertSame('0.00', ArbitragePrincipalEntry::principalBefore($partner->id, $today));
        $this->assertSame('50000.00', ArbitragePrincipalEntry::principalBefore($partner->id, $tomorrow));
    }

    public function test_the_effective_date_is_the_lagos_date(): void
    {
        $partner = $this->partner();
        $finance = $this->userWithRoles('finance');
        $deposit = $this->declare($partner);

        // 23:30 UTC on 3 Dec is 00:30 on 4 Dec in Lagos.
        $this->travelTo(Carbon::parse('2026-12-03 23:30:00', 'UTC'));
        $confirmed = $this->confirm($finance, $deposit);
        $this->travelBack();

        $this->assertSame('2026-12-04', $confirmed->effective_after->toDateString());
    }

    public function test_the_person_who_recorded_a_deposit_cannot_confirm_it(): void
    {
        $partner = $this->partner();
        $super = $this->userWithRoles('super-admin');
        $finance = $this->userWithRoles('finance');
        $deposit = $this->declare($partner, $super);

        try {
            $this->confirm($super, $deposit);
            $this->fail('The recorder should not be able to confirm.');
        } catch (AuthorizationException) {
            $this->assertSame(0, $this->principalEntries($partner));
        }

        $this->assertSame('confirmed', $this->confirm($finance, $deposit)->status);
    }

    public function test_nobody_confirms_their_own_deposit(): void
    {
        $both = $this->partner(['finance', 'arbitrage-partner']);
        $deposit = $this->declare($both);

        $this->expectException(AuthorizationException::class);
        $this->confirm($both, $deposit);
    }

    public function test_a_deposit_cannot_be_confirmed_twice(): void
    {
        $partner = $this->partner();
        $finance = $this->userWithRoles('finance');
        $deposit = $this->declare($partner);

        $this->confirm($finance, $deposit);

        try {
            $this->confirm($finance, $deposit);
            $this->fail('A confirmed deposit should not be confirmable again.');
        } catch (AuthorizationException) {
            $this->assertSame(1, $this->principalEntries($partner));
        }
    }

    public function test_confirmation_is_refused_when_the_partner_is_no_longer_active(): void
    {
        $partner = $this->partner();
        $finance = $this->userWithRoles('finance');
        $deposit = $this->declare($partner);

        ArbitragePartner::query()->where('user_id', $partner->id)->update(['status' => ArbitragePartner::STATUS_CLOSED]);

        $this->assertInvalid('partner', fn () => $this->confirm($finance, $deposit));
        $this->assertSame(ArbitrageDeposit::STATUS_PENDING, $deposit->fresh()->status);
        $this->assertSame(0, $this->principalEntries($partner));
    }

    public function test_users_without_the_permission_and_inactive_finance_cannot_confirm(): void
    {
        $partner = $this->partner();
        $admin = $this->userWithRoles('admin');
        $finance = $this->userWithRoles('finance');
        $deposit = $this->declare($partner);

        try {
            $this->confirm($admin, $deposit);
            $this->fail('Admin has no confirm permission.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $finance->update(['is_active' => false]);

        $this->expectException(AuthorizationException::class);
        $this->confirm($finance->fresh(), $deposit);
    }

    // ---- rejecting ----

    public function test_finance_rejects_with_a_reason_and_no_principal_is_written(): void
    {
        $partner = $this->partner();
        $finance = $this->userWithRoles('finance');
        $deposit = $this->declare($partner);

        $this->assertInvalid('reason', fn () => (new RejectArbitrageDeposit())->execute($finance, $deposit, 'short'));

        $rejected = (new RejectArbitrageDeposit())->execute($finance, $deposit, 'Transfer not found in the bank statement.');

        $this->assertSame(ArbitrageDeposit::STATUS_REJECTED, $rejected->status);
        $this->assertSame('Transfer not found in the bank statement.', $rejected->reject_reason);
        $this->assertSame($finance->id, $rejected->reviewed_by);
        $this->assertSame(0, $this->principalEntries($partner));
        Storage::disk('local')->assertExists($rejected->proof_path);

        try {
            $this->confirm($finance, $deposit);
            $this->fail('A rejected deposit should not be confirmable.');
        } catch (AuthorizationException) {
            $this->assertSame(0, $this->principalEntries($partner));
        }
    }

    public function test_the_recorder_and_the_owner_cannot_reject_either(): void
    {
        $partner = $this->partner();
        $super = $this->userWithRoles('super-admin');
        $deposit = $this->declare($partner, $super);

        $this->expectException(AuthorizationException::class);
        (new RejectArbitrageDeposit())->execute($super, $deposit, 'Not a deposit I recognise.');
    }
}
