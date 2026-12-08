<?php

namespace Tests\Feature\Arbitrage;

use App\Models\Role;
use App\Models\StaffOnboardingToken;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PartnerOnboardingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    /** Returns [raw token, user]. */
    private function invite(?string $role): array
    {
        $raw = Str::random(64);
        $user = User::create([
            'name' => 'Ada Obi',
            'email' => Str::random(8).'@example.com',
            'password' => Str::random(40),
            'is_active' => false,
            'password_set_at' => null,
        ]);

        if ($role !== null) {
            $user->roles()->attach(Role::where('slug', $role)->value('id'));
        }

        StaffOnboardingToken::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'token_hash' => hash('sha256', $raw),
            'expires_at' => now()->addHours(24),
        ]);

        return [$raw, $user];
    }

    public function test_a_partner_sees_partner_wording(): void
    {
        [$raw] = $this->invite('arbitrage-partner');

        $response = $this->get(route('staff.onboarding.show', ['token' => $raw]));

        $response->assertOk()
            ->assertSee('Set up your partner account')
            ->assertSee('Arbitrage partner account');
        $this->assertStringNotContainsStringIgnoringCase('staff account', $response->getContent());
    }

    public function test_a_staff_member_still_sees_staff_wording(): void
    {
        [$raw] = $this->invite('sales');

        $this->get(route('staff.onboarding.show', ['token' => $raw]))
            ->assertOk()
            ->assertSee('Set up your staff account')
            ->assertDontSee('Set up your partner account');
    }

    public function test_a_partner_can_still_set_a_password_and_is_activated(): void
    {
        [$raw, $user] = $this->invite('arbitrage-partner');

        $this->post(route('staff.onboarding.store', ['token' => $raw]), [
            'password' => 'Correct-Horse-Battery-9',
            'password_confirmation' => 'Correct-Horse-Battery-9',
        ])->assertRedirect(route('login'));

        $user = $user->fresh();
        $this->assertTrue((bool) $user->is_active);
        $this->assertNotNull($user->password_set_at);
    }
}
