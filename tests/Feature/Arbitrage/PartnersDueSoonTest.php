<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\RequestPrincipalWithdrawal;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnersDueSoonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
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

    private function partnerWithRequest(string $amount, int $daysLeft): User
    {
        $user = $this->userWithRoles('arbitrage-partner');
        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ]);
        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id, 'type' => 'deposit', 'amount' => '100000.00', 'effective_after' => '2020-01-01',
        ]);
        $w = (new RequestPrincipalWithdrawal())->execute($user, $amount);
        $w->update(['matures_on' => Carbon::parse(StoreBusinessDay::today())->addDays($daysLeft)->toDateString()]);

        return $user;
    }

    public function test_the_screen_shows_each_partners_request_and_the_total(): void
    {
        $a = $this->partnerWithRequest('20000', 4);
        $this->partnerWithRequest('5000', 20);

        $this->actingAs($this->userWithRoles('admin'))->get(route('arbitrage.partners.index'))
            ->assertOk()
            ->assertSee('Principal withdrawal')
            ->assertSee('₦25,000.00')
            ->assertSee('2 requests')
            ->assertSee('4 days remaining')
            ->assertSee('20 days remaining')
            ->assertSee('See the countdown');
    }

    public function test_a_partner_with_no_request_shows_nothing_and_the_total_is_zero(): void
    {
        $user = $this->userWithRoles('arbitrage-partner');
        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
        ]);

        $this->actingAs($this->userWithRoles('admin'))->get(route('arbitrage.partners.index'))
            ->assertOk()->assertSee('₦0.00')->assertSee('0 requests');
    }
}
