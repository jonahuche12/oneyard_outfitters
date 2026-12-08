<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\ApproveArbitrageKyc;
use App\Actions\Arbitrage\RecordArbitrageKycView;
use App\Actions\Arbitrage\RejectArbitrageKyc;
use App\Actions\Arbitrage\SubmitArbitrageKyc;
use App\Jobs\SendArbitrageMail;
use App\Mail\ArbitrageKycReviewed;
use App\Mail\ArbitrageKycSubmitted;
use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageKycNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RbacSeeder::class);
    }

    private function user(string $slug, array $over = []): User
    {
        $u = User::factory()->create(array_merge(['is_active' => true], $over));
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

    private function submit(User $u, string $bvn = '12345678901', string $nin = '10987654321'): ArbitrageKycSubmission
    {
        return app(SubmitArbitrageKyc::class)->execute($u, [
            'legal_name' => 'Ada Chioma Obi', 'date_of_birth' => '1990-05-20', 'phone' => '08012345678',
            'address' => '1 Secret Street', 'bvn' => $bvn, 'nin' => $nin,
            'source_of_funds' => 'Salary', 'next_of_kin_name' => 'Chi Obi', 'next_of_kin_phone' => '08000000000',
            'next_of_kin_relationship' => 'Brother', 'payout_bank_code' => '058',
            'payout_account_name' => 'Ada Obi', 'payout_account_number' => '0123456789',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'selfie' => UploadedFile::fake()->image('me.png'),
            'consent' => '1',
        ]);
    }

    private function sentTo(string $email): int
    {
        return Queue::pushed(SendArbitrageMail::class)->filter(fn ($j) => $j->to === $email)->count();
    }

    private function approveWithViews(User $finance, ArbitrageKycSubmission $row): ArbitrageKycSubmission
    {
        $view = app(RecordArbitrageKycView::class);
        $view->execute($finance, $row, 'identity_numbers');
        $view->execute($finance, $row, 'id_document');

        return app(ApproveArbitrageKyc::class)->execute($finance, $row);
    }

    public function test_a_submission_notifies_reviewers_but_not_the_partner(): void
    {
        $this->user('finance', ['email' => 'fin@example.test']);
        $this->user('admin', ['email' => 'adm@example.test']);
        $this->user('sales', ['email' => 'sales@example.test']);
        $this->user('finance', ['email' => 'off@example.test', 'is_active' => false]);
        $partner = $this->partner();

        Queue::fake();
        $this->submit($partner);

        $this->assertSame(1, $this->sentTo('fin@example.test'));
        $this->assertSame(1, $this->sentTo('adm@example.test'));
        $this->assertSame(0, $this->sentTo('sales@example.test'));
        $this->assertSame(0, $this->sentTo('off@example.test'));
        $this->assertSame(0, $this->sentTo($partner->email));
    }

    public function test_the_submitted_email_holds_no_identity_data(): void
    {
        $partner = $this->partner();
        $row = $this->submit($partner);

        $html = (new ArbitrageKycSubmitted($row->fresh()))->render();

        $this->assertStringContainsString($partner->name, $html);
        foreach (['12345678901', '10987654321', '0123456789', '8901', '4321', '6789', 'Secret Street', 'Chioma'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
    }

    public function test_approval_and_rejection_email_the_partner_only(): void
    {
        $finance = $this->user('finance', ['email' => 'fin@example.test']);
        $partner = $this->partner();
        $row = $this->submit($partner);

        Queue::fake();
        $this->approveWithViews($finance, $row);
        $this->assertSame(1, $this->sentTo($partner->email));
        $this->assertSame(1, Queue::pushed(SendArbitrageMail::class)->count());

        $second = $this->partner();
        $row2 = $this->submit($second, '22222222222', '33333333333');
        Queue::fake();
        app(RejectArbitrageKyc::class)->execute($finance, $row2, 'The ID photo is unreadable.');

        $this->assertSame(1, $this->sentTo($second->email));
        $this->assertSame(1, Queue::pushed(SendArbitrageMail::class)->count());
    }

    public function test_the_rejected_email_escapes_the_reason_and_holds_no_identity_data(): void
    {
        $finance = $this->user('finance');
        $row = $this->submit($this->partner());
        app(RejectArbitrageKyc::class)->execute($finance, $row, 'The ID photo is <b>unreadable</b>.');

        $html = (new ArbitrageKycReviewed($row->fresh()))->render();
        $this->assertStringContainsString('not approved', $html);
        $this->assertStringContainsString('&lt;b&gt;unreadable&lt;/b&gt;', $html);
        $this->assertStringContainsString('Submit Again', $html);
        foreach (['12345678901', '10987654321', '0123456789', 'Secret Street'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
    }

    public function test_an_approved_email_links_to_the_partner_page(): void
    {
        $finance = $this->user('finance');
        $done = $this->approveWithViews($finance, $this->submit($this->partner()));

        $html = (new ArbitrageKycReviewed($done))->render();
        $this->assertStringContainsString('verified', $html);
        $this->assertStringContainsString(route('arbitrage.partner.show'), $html);
        $this->assertStringContainsString('View My Arbitrage Account', $html);
    }

    public function test_refused_actions_send_nothing(): void
    {
        $finance = $this->user('finance', ['email' => 'fin@example.test']);
        $partner = $this->partner();
        $row = $this->submit($partner);

        Queue::fake();

        foreach ([
            fn () => app(RejectArbitrageKyc::class)->execute($finance, $row, 'short'),
            fn () => app(ApproveArbitrageKyc::class)->execute($finance, $row),
            fn () => $this->submit($partner),
        ] as $attempt) {
            try {
                $attempt();
            } catch (ValidationException) {
            }
        }

        Queue::assertNothingPushed();
    }
}
