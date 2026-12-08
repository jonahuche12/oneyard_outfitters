<?php

namespace Tests\Feature\Arbitrage;

use App\Jobs\SendArbitrageMail;
use App\Mail\ArbitrageTermsUpdated;
use App\Models\ArbitragePartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ArbitrageTermsNoticeTest extends TestCase
{
    use RefreshDatabase;

    private function partner(array $profile = [], array $user = []): User
    {
        $u = User::factory()->create(array_merge(['is_active' => true], $user));

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $u->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => 'draft-1',
            'terms_accepted_at' => now(),
        ], $profile));

        return $u;
    }

    public function test_partners_on_an_old_version_are_queued_an_email(): void
    {
        Queue::fake();
        $old = $this->partner();
        $never = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);

        $this->artisan('arbitrage:notify-terms')->assertExitCode(0);

        Queue::assertPushed(SendArbitrageMail::class, 2);
        Queue::assertPushed(SendArbitrageMail::class, fn ($j) => $j->to === $old->email && $j->mailable instanceof ArbitrageTermsUpdated);
        Queue::assertPushed(SendArbitrageMail::class, fn ($j) => $j->to === $never->email);
    }

    public function test_current_inactive_and_closed_partners_are_skipped(): void
    {
        Queue::fake();
        $this->partner(['terms_version' => config('arbitrage.terms_version')]);
        $this->partner([], ['is_active' => false]);
        $this->partner(['status' => ArbitragePartner::STATUS_CLOSED]);

        $this->artisan('arbitrage:notify-terms')->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function test_dry_run_sends_nothing(): void
    {
        Queue::fake();
        $this->partner();

        $this->artisan('arbitrage:notify-terms --dry-run')->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function test_the_email_renders_the_new_terms(): void
    {
        $u = $this->partner();

        $html = (new ArbitrageTermsUpdated($u))->render();

        $this->assertStringContainsString('30%', $html);
        $this->assertStringContainsString('15%', $html);
        $this->assertStringContainsString('Review and Accept', $html);
        $this->assertStringNotContainsString('guaranteed return', strtolower($html));
    }
}
