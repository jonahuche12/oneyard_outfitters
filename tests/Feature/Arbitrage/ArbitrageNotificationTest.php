<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\ConfirmArbitrageDeposit;
use App\Actions\Arbitrage\RejectArbitrageDeposit;
use App\Actions\Arbitrage\SubmitArbitrageDeposit;
use App\Jobs\SendArbitrageMail;
use App\Mail\ArbitrageDepositDeclared;
use App\Mail\ArbitrageDepositReviewed;
use App\Mail\ArbitragePoolShareCredited;
use App\Models\ArbitrageCycle;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\ArbitragePoolShare;
use App\Models\Role;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageNotifier;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArbitrageNotificationTest extends TestCase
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

    private function partner(): User
    {
        $user = $this->userWithRoles('arbitrage-partner');

        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ]);

        return $user;
    }

    private function declare(User $actor, User $partner): ArbitrageDeposit
    {
        return (new SubmitArbitrageDeposit())->execute($actor, $partner, [
            'amount' => '50000.00',
            'method' => 'bank_transfer',
            'reference' => 'TRX-N1',
            'proof' => UploadedFile::fake()->image('proof.jpg'),
        ]);
    }

    private function recipients(): array
    {
        $emails = [];
        Queue::assertPushed(SendArbitrageMail::class, function ($job) use (&$emails) {
            $emails[] = $job->to;

            return true;
        });

        return $emails;
    }

    public function test_a_deposit_recorded_by_an_admin_notifies_partner_other_admins_and_finance_but_not_the_recorder(): void
    {
        Queue::fake();

        $partner = $this->partner();
        $recorder = $this->userWithRoles('admin');
        $otherAdmin = $this->userWithRoles('admin');
        $finance = $this->userWithRoles('finance');

        $this->declare($recorder, $partner);

        $emails = $this->recipients();

        $this->assertEqualsCanonicalizing(
            [$partner->email, $otherAdmin->email, $finance->email],
            $emails
        );
        $this->assertNotContains($recorder->email, $emails);
    }

    public function test_a_self_declared_deposit_does_not_email_the_partner_but_does_email_staff(): void
    {
        Queue::fake();

        $partner = $this->partner();
        $admin = $this->userWithRoles('admin');
        $finance = $this->userWithRoles('finance');

        $this->declare($partner, $partner);

        $emails = $this->recipients();

        $this->assertEqualsCanonicalizing([$admin->email, $finance->email], $emails);
        $this->assertNotContains($partner->email, $emails);
    }

    public function test_inactive_staff_are_not_notified(): void
    {
        Queue::fake();

        $partner = $this->partner();
        $inactive = $this->userWithRoles('finance');
        $inactive->forceFill(['is_active' => false])->save();
        $finance = $this->userWithRoles('finance');

        $this->declare($partner, $partner);

        $emails = $this->recipients();

        $this->assertContains($finance->email, $emails);
        $this->assertNotContains($inactive->email, $emails);
    }

    public function test_confirming_a_deposit_emails_the_partner_only(): void
    {
        $partner = $this->partner();
        $deposit = $this->declare($partner, $partner);

        Queue::fake();

        (new ConfirmArbitrageDeposit())->execute($this->userWithRoles('finance'), $deposit);

        Queue::assertPushed(SendArbitrageMail::class, 1);
        Queue::assertPushed(SendArbitrageMail::class, fn ($job) => $job->to === $partner->email
            && $job->mailable instanceof ArbitrageDepositReviewed);
    }

    public function test_rejecting_a_deposit_emails_the_partner_only(): void
    {
        $partner = $this->partner();
        $deposit = $this->declare($partner, $partner);

        Queue::fake();

        (new RejectArbitrageDeposit())->execute($this->userWithRoles('finance'), $deposit, 'Transfer was not received.');

        Queue::assertPushed(SendArbitrageMail::class, 1);
        Queue::assertPushed(SendArbitrageMail::class, fn ($job) => $job->to === $partner->email);
    }

    public function test_a_refused_review_sends_nothing(): void
    {
        $partner = $this->partner();
        $deposit = $this->declare($partner, $partner);

        Queue::fake();

        try {
            (new ConfirmArbitrageDeposit())->execute($partner, $deposit);
        } catch (\Throwable $e) {
            // expected: owner cannot confirm
        }

        Queue::assertNothingPushed();
    }

    public function test_pool_notices_go_only_to_active_partners_with_a_share_above_zero(): void
    {
        $paid = $this->partner();
        $zero = $this->partner();
        $inactive = $this->partner();
        $inactive->forceFill(['is_active' => false])->save();
        $finance = $this->userWithRoles('finance');

        $cycle = ArbitrageCycle::query()->create([
            'cycle_number' => 1,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-08',
            'status' => ArbitrageCycle::STATUS_FINALIZED,
        ]);

        $pool = ArbitragePool::query()->create([
            'arbitrage_cycle_id' => $cycle->id,
            'total_net_profit' => '100000.00',
            'rate' => '0.0500',
            'pool_amount' => '5000.00',
            'total_principal' => '100000.00',
            'distributed_amount' => '5000.00',
            'remainder_amount' => '0.00',
            'snapshot' => [],
            'finalized_by' => $finance->id,
            'finalized_at' => now(),
        ]);

        foreach ([[$paid, '3000.00'], [$zero, '0.00'], [$inactive, '2000.00']] as [$user, $amount]) {
            ArbitragePoolShare::query()->create([
                'arbitrage_pool_id' => $pool->id,
                'user_id' => $user->id,
                'principal' => '50000.00',
                'amount' => $amount,
            ]);
        }

        Queue::fake();

        ArbitrageNotifier::poolFinalized($pool->id);

        Queue::assertPushed(SendArbitrageMail::class, 1);
        Queue::assertPushed(SendArbitrageMail::class, fn ($job) => $job->to === $paid->email
            && $job->mailable instanceof ArbitragePoolShareCredited);
    }

    public function test_every_mailable_renders_its_view(): void
    {
        $partner = $this->partner();
        $deposit = $this->declare($partner, $partner);

        $declared = (new ArbitrageDepositDeclared($deposit))->render();
        $this->assertStringContainsString('50,000.00', $declared);
        $this->assertStringContainsString(route('arbitrage.deposits.index'), $declared);

        $rejected = (new RejectArbitrageDeposit())->execute($this->userWithRoles('finance'), $deposit, 'Transfer was not received.');
        $html = (new ArbitrageDepositReviewed($rejected))->render();
        $this->assertStringContainsString('Transfer was not received.', $html);
        $this->assertStringContainsString(route('arbitrage.partner.show'), $html);

        $second = $this->declare($partner, $partner);
        $confirmed = (new ConfirmArbitrageDeposit())->execute($this->userWithRoles('finance'), $second);
        $this->assertStringContainsString('Your deposit was confirmed', (new ArbitrageDepositReviewed($confirmed))->render());
    }
}
