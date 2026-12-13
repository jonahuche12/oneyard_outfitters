<?php

namespace Tests\Feature\Rewards;

use App\Models\RewardTier;
use App\Models\RewardTierAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedRewardTiersTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_the_five_default_tiers_with_audit_rows(): void
    {
        $this->artisan('rewards:seed-tiers')->assertSuccessful();

        $this->assertSame(5, RewardTier::query()->count());
        $this->assertSame(5, RewardTierAudit::query()->count());

        $expected = [
            '10000.00' => '200.00',
            '20000.00' => '300.00',
            '30000.00' => '400.00',
            '40000.00' => '400.00',
            '50000.00' => '500.00',
        ];

        foreach ($expected as $min => $reward) {
            $tier = RewardTier::query()->where('min_amount', $min)->first();

            $this->assertNotNull($tier, "Missing tier {$min}");
            $this->assertSame($reward, (string) $tier->reward_amount);
            $this->assertTrue($tier->is_active);
        }
    }

    public function test_running_twice_creates_nothing_new(): void
    {
        $this->artisan('rewards:seed-tiers')->assertSuccessful();
        $this->artisan('rewards:seed-tiers')->assertSuccessful();

        $this->assertSame(5, RewardTier::query()->count());
        $this->assertSame(5, RewardTierAudit::query()->count());
    }

    public function test_an_existing_tier_is_never_overwritten(): void
    {
        $this->artisan('rewards:seed-tiers')->assertSuccessful();

        RewardTier::query()
            ->where('min_amount', '20000.00')
            ->update(['reward_amount' => '350.00']);

        $this->artisan('rewards:seed-tiers')->assertSuccessful();

        $tier = RewardTier::query()->where('min_amount', '20000.00')->first();
        $this->assertSame('350.00', (string) $tier->reward_amount);
    }
}
