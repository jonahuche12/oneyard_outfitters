<?php

namespace Tests\Feature\Arbitrage;

use App\Jobs\SendStaffOnboardingWhatsApp;
use App\Actions\Arbitrage\ConvertArbitrageProspect;
use App\Actions\Arbitrage\RejectArbitrageProspect;
use App\Actions\Arbitrage\SubmitArbitrageInterest;
use App\Mail\StaffOnboardingInvitation;
use App\Models\ArbitragePartner;
use App\Models\ArbitrageProspect;
use App\Models\Role;
use App\Models\StaffOnboardingToken;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ConvertRejectArbitrageProspectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Mail::fake();
        Bus::fake();
    }

    private function userWith(string $slug, bool $active = true): User
    {
        $u = User::create([
            'name' => 'U '.Str::random(5),
            'email' => Str::random(8).'@example.com',
            'password' => Str::random(40),
            'is_active' => $active,
        ]);
        $u->roles()->attach(Role::where('slug', $slug)->value('id'));

        return $u;
    }

    private function prospect(string $status = 'new'): ArbitrageProspect
    {
        return ArbitrageProspect::create([
            'full_name' => 'Ada Obi', 'email' => 'ada@example.com', 'email_key' => 'ada@example.com',
            'whatsapp' => '08031234567', 'whatsapp_key' => '2348031234567', 'status' => $status,
        ]);
    }

    public function test_convert_creates_an_inactive_partner_account_and_invites_them(): void
    {
        $admin = $this->userWith('super-admin');
        $p = $this->prospect();

        $result = app(ConvertArbitrageProspect::class)->execute($admin, $p);

        $user = User::where('email', 'ada@example.com')->firstOrFail();
        $this->assertSame('Ada Obi', $user->name);
        $this->assertSame('+2348031234567', $user->phone);
        $this->assertFalse((bool) $user->is_active);
        $this->assertNull($user->password_set_at);
        $this->assertTrue($user->roles()->where('slug', 'arbitrage-partner')->exists());
        $this->assertSame('active', ArbitragePartner::where('user_id', $user->id)->value('status'));

        $token = StaffOnboardingToken::where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($token->expires_at->between(now()->addHours(23), now()->addHours(25)));

        $this->assertSame('converted', $result->status);
        $this->assertSame($user->id, $result->user_id);
        $this->assertSame($admin->id, $result->reviewed_by);
        $this->assertNotNull($result->reviewed_at);

        Mail::assertQueued(\App\Mail\ArbitragePartnerWelcome::class, 1);
        Mail::assertNotQueued(StaffOnboardingInvitation::class);
        Bus::assertNotDispatched(SendStaffOnboardingWhatsApp::class);
    }

    public function test_only_super_admin_can_convert(): void
    {
        $p = $this->prospect();
        foreach (['admin', 'finance'] as $role) {
            try {
                app(ConvertArbitrageProspect::class)->execute($this->userWith($role), $p);
                $this->fail('Expected an authorization error.');
            } catch (AuthorizationException $e) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame('new', $p->fresh()->status);
        $this->assertSame(0, User::where('email', 'ada@example.com')->count());
    }

    public function test_a_prospect_cannot_be_converted_twice(): void
    {
        $admin = $this->userWith('super-admin');
        $p = $this->prospect();
        app(ConvertArbitrageProspect::class)->execute($admin, $p);

        $this->expectException(AuthorizationException::class);
        app(ConvertArbitrageProspect::class)->execute($admin, $p);
    }

    public function test_convert_is_refused_if_a_user_took_the_details_meanwhile(): void
    {
        $admin = $this->userWith('super-admin');
        $p = $this->prospect();
        User::create(['name' => 'Other', 'email' => 'ada@example.com', 'password' => Str::random(40), 'is_active' => true]);

        try {
            app(ConvertArbitrageProspect::class)->execute($admin, $p);
            $this->fail('Expected a validation error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('prospect', $e->errors());
        }

        $this->assertSame('new', $p->fresh()->status);
        $this->assertNull($p->fresh()->user_id);
        Mail::assertNothingQueued();
    }

    public function test_a_missing_role_rolls_everything_back(): void
    {
        $admin = $this->userWith('super-admin');
        $p = $this->prospect();
        Role::where('slug', 'arbitrage-partner')->delete();

        try {
            app(ConvertArbitrageProspect::class)->execute($admin, $p);
            $this->fail('Expected a validation error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('prospect', $e->errors());
        }

        $this->assertSame(0, User::where('email', 'ada@example.com')->count());
        $this->assertSame('new', $p->fresh()->status);
    }

    public function test_reject_records_the_reason_and_keeps_the_details_blocked(): void
    {
        $admin = $this->userWith('super-admin');
        $p = $this->prospect();

        $r = app(RejectArbitrageProspect::class)->execute($admin, $p, '  Not a fit for the network right now.  ');

        $this->assertSame('rejected', $r->status);
        $this->assertSame('Not a fit for the network right now.', $r->reject_reason);
        $this->assertSame($admin->id, $r->reviewed_by);
        $this->assertSame(0, User::where('email', 'ada@example.com')->count());

        $this->expectException(ValidationException::class);
        app(SubmitArbitrageInterest::class)->execute([
            'full_name' => 'Ada Obi', 'email' => 'ada@example.com', 'whatsapp' => '08037770000',
        ]);
    }

    public function test_reject_needs_a_proper_reason(): void
    {
        $admin = $this->userWith('super-admin');
        $p = $this->prospect();

        foreach ([null, '', 'short', str_repeat('x', 501)] as $bad) {
            try {
                app(RejectArbitrageProspect::class)->execute($admin, $p, $bad);
                $this->fail('Expected a validation error.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('reason', $e->errors());
            }
        }
        $this->assertSame('new', $p->fresh()->status);
    }

    public function test_only_super_admin_can_reject_and_only_new_prospects(): void
    {
        $p = $this->prospect();

        try {
            app(RejectArbitrageProspect::class)->execute($this->userWith('admin'), $p, 'A valid reason here.');
            $this->fail('Expected an authorization error.');
        } catch (AuthorizationException $e) {
            $this->assertTrue(true);
        }

        $admin = $this->userWith('super-admin');
        app(RejectArbitrageProspect::class)->execute($admin, $p, 'A valid reason here.');

        $this->expectException(AuthorizationException::class);
        app(RejectArbitrageProspect::class)->execute($admin, $p, 'A valid reason here.');
    }
}
