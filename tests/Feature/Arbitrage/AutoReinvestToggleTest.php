<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitragePartner;
use App\Models\ArbitrageReinvestSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoReinvestToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.auto_reinvest_enabled' => true]);
        $this->seed(RbacSeeder::class);
    }

    private function partner(array $profile = []): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'arbitrage-partner')->firstOrFail());

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        return $user->fresh();
    }

    private function save(User $user, array $data)
    {
        return $this->actingAs($user)->from(route('arbitrage.partner.show'))
            ->post(route('arbitrage.partner.auto-reinvest'), $data);
    }

    private function card(User $user): string
    {
        $this->actingAs($user);

        return view('arbitrage.partner.auto-reinvest')->render();
    }

    public function test_a_partner_turns_it_on_with_the_confirmation(): void
    {
        $user = $this->partner();

        $this->save($user, ['percent' => 50, 'confirm' => '1'])
            ->assertRedirect(route('arbitrage.partner.show'))
            ->assertSessionHas('status');

        $this->assertSame(50, ArbitragePartner::query()->firstOrFail()->auto_reinvest_percent);
        $this->assertSame(1, ArbitrageReinvestSetting::query()->count());
    }

    public function test_it_can_return_to_the_wallet(): void
    {
        $this->save($this->partner(), ['percent' => 25, 'confirm' => '1', 'return_to' => 'wallet'])
            ->assertRedirect(route('wallet.index'));
    }

    public function test_turning_it_on_needs_the_confirmation_box(): void
    {
        $this->save($this->partner(), ['percent' => 50])->assertSessionHasErrors('confirm');

        $this->assertSame(0, ArbitragePartner::query()->firstOrFail()->auto_reinvest_percent);
        $this->assertSame(0, ArbitrageReinvestSetting::query()->count());
    }

    public function test_only_the_listed_percentages_are_accepted(): void
    {
        $user = $this->partner();

        $this->save($user, ['percent' => 33, 'confirm' => '1'])->assertSessionHasErrors('percent');
        $this->save($user, [])->assertSessionHasErrors('percent');
    }

    public function test_turning_it_off_needs_no_confirmation_even_with_the_feature_off(): void
    {
        config(['arbitrage.auto_reinvest_enabled' => false]);
        $user = $this->partner(['auto_reinvest_percent' => 75]);

        $this->save($user, ['percent' => 0])->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertSame(0, ArbitragePartner::query()->firstOrFail()->auto_reinvest_percent);
    }

    public function test_turning_it_on_is_refused_while_the_feature_is_off(): void
    {
        config(['arbitrage.auto_reinvest_enabled' => false]);

        $this->save($this->partner(), ['percent' => 50, 'confirm' => '1'])->assertSessionHasErrors('percent');

        $this->assertSame(0, ArbitragePartner::query()->firstOrFail()->auto_reinvest_percent);
    }

    public function test_a_user_who_is_not_a_partner_is_forbidden(): void
    {
        $someone = User::factory()->create(['is_active' => true]);

        $this->save($someone, ['percent' => 50, 'confirm' => '1'])->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->post(route('arbitrage.partner.auto-reinvest'), ['percent' => 50])->assertRedirect();
    }

    public function test_the_partner_page_shows_the_card(): void
    {
        $this->actingAs($this->partner())
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('Automatic reinvestment')
            ->assertSee(route('arbitrage.partner.auto-reinvest'), false);
    }

    public function test_the_card_says_it_is_not_available_while_the_feature_is_off(): void
    {
        config(['arbitrage.auto_reinvest_enabled' => false]);

        $html = $this->card($this->partner());

        $this->assertStringContainsString('Automatic reinvestment is not available yet', $html);
        $this->assertStringNotContainsString(route('arbitrage.partner.auto-reinvest'), $html);
    }

    public function test_the_card_shows_the_choices_and_the_current_setting(): void
    {
        $html = $this->card($this->partner(['auto_reinvest_percent' => 75]));

        $this->assertStringContainsString('Currently reinvesting 75% of each payout.', $html);
        $this->assertStringContainsString(route('arbitrage.partner.auto-reinvest'), $html);
        foreach ([25, 50, 75, 100] as $p) {
            $this->assertStringContainsString('value="'.$p.'"', $html);
        }
        $this->assertStringContainsString('name="confirm"', $html);
    }

    public function test_the_card_asks_for_the_terms_when_they_are_out_of_date(): void
    {
        $html = $this->card($this->partner(['terms_version' => 'older-version']));

        $this->assertStringContainsString('Accept the current partnership terms to turn this on.', $html);
        $this->assertStringNotContainsString('value="50"', $html);
    }

    public function test_the_card_lists_recent_changes(): void
    {
        $user = $this->partner();
        $this->save($user, ['percent' => 50, 'confirm' => '1']);

        $this->assertStringContainsString('0% to 50%', $this->card($user->fresh()));
    }
}
