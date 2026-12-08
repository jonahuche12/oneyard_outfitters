<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\ConvertArbitrageProspect;
use App\Jobs\SendStaffOnboardingWhatsApp;
use App\Mail\ArbitragePartnerWelcome;
use App\Mail\StaffOnboardingInvitation;
use App\Models\ArbitrageProspect;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArbitragePartnerWelcomeTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://example.test/setup/abc123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Mail::fake();
        Bus::fake();
    }

    private function userWith(?string $slug): User
    {
        $u = User::create([
            'name' => 'Ada Obi',
            'email' => Str::random(8).'@example.com',
            'password' => Str::random(40),
            'is_active' => true,
        ]);

        if ($slug !== null) {
            $u->roles()->attach(Role::where('slug', $slug)->value('id'));
        }

        return $u->fresh();
    }

    private function prospect(): ArbitrageProspect
    {
        return ArbitrageProspect::create([
            'full_name' => 'Ada Obi', 'email' => 'ada@example.com', 'email_key' => 'ada@example.com',
            'whatsapp' => '08031234567', 'whatsapp_key' => '2348031234567', 'status' => 'new',
        ]);
    }

    private function html(?string $role = 'arbitrage-partner'): string
    {
        return (new ArbitragePartnerWelcome($this->userWith($role), self::URL))->render();
    }

    public function test_the_email_is_a_partner_welcome_and_not_a_staff_message(): void
    {
        $mail = new ArbitragePartnerWelcome($this->userWith('arbitrage-partner'), self::URL);
        $html = $mail->render();

        $this->assertStringContainsString('Ada Obi', $html);
        $this->assertStringContainsString(self::URL, $html);
        $this->assertStringContainsString('24 hours', $html);
        $this->assertStringContainsString('partnership terms', $html);
        $this->assertStringContainsString('identity verification', $html);
        $this->assertStringContainsStringIgnoringCase('arbitrage partnership', $mail->envelope()->subject);
        $this->assertStringNotContainsStringIgnoringCase('staff', $html);
        $this->assertStringNotContainsStringIgnoringCase('staff', $mail->envelope()->subject);
    }

    public function test_the_email_lists_the_role_and_the_access_the_account_holds(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('Your access', $html);
        $this->assertStringContainsString(Role::where('slug', 'arbitrage-partner')->value('name'), $html);
        $this->assertStringContainsString('principal, cycles and earnings', $html);
    }

    public function test_an_account_with_no_role_gets_no_access_box(): void
    {
        $html = $this->html(null);

        $this->assertStringNotContainsString('Your access', $html);
        $this->assertStringContainsString(self::URL, $html);
    }

    public function test_the_email_makes_no_promises_about_returns(): void
    {
        $html = $this->html();

        $this->assertStringNotContainsStringIgnoringCase('guarantee', $html);
        $this->assertStringNotContainsStringIgnoringCase('profit', $html);
        $this->assertSame(0, preg_match('/\d\s*%/', strip_tags($html)), 'No percentage figures in the visible text');
    }

    public function test_converting_a_request_sends_the_partner_email_and_not_the_staff_one(): void
    {
        $admin = $this->userWith('super-admin');

        app(ConvertArbitrageProspect::class)->execute($admin, $this->prospect());

        Mail::assertQueued(ArbitragePartnerWelcome::class, fn ($m) => $m->hasTo('ada@example.com') && $m->partner->email === 'ada@example.com');
        Mail::assertNotQueued(StaffOnboardingInvitation::class);
    }

    public function test_whatsapp_is_not_sent_to_converted_partners_by_default(): void
    {
        app(ConvertArbitrageProspect::class)->execute($this->userWith('super-admin'), $this->prospect());

        Bus::assertNotDispatched(SendStaffOnboardingWhatsApp::class);
    }

    public function test_whatsapp_is_sent_when_the_config_turns_it_on(): void
    {
        config(['arbitrage.prospects.whatsapp_onboarding' => true]);

        app(ConvertArbitrageProspect::class)->execute($this->userWith('super-admin'), $this->prospect());

        Bus::assertDispatched(SendStaffOnboardingWhatsApp::class);
    }
}
