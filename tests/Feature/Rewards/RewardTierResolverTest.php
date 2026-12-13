<?php

namespace Tests\Feature\Rewards;

use App\Models\RewardTier;
use App\Models\RewardTierAudit;
use App\Support\Rewards\RewardTierResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardTierResolverTest extends TestCase
{
    use RefreshDatabase;

    private function seedTiers(): void
    {
        $this->artisan('rewards:seed-tiers')->assertSuccessful();
    }

    public function test_every_boundary_resolves_to_the_agreed_reward(): void
    {
        $this->seedTiers();
        $resolver = new RewardTierResolver();

        $cases = [
            '0' => null,
            '9999.99' => null,
            '10000' => '200.00',
            '10000.00' => '200.00',
            '19999.99' => '200.00',
            '20000' => '300.00',
            '29999.99' => '300.00',
            '30000' => '400.00',
            '39999.99' => '400.00',
            '40000' => '400.00',
            '49999.99' => '400.00',
            '50000' => '500.00',
            '50000.01' => '500.00',
            '500000' => '500.00',
        ];

        foreach ($cases as $amount => $expected) {
            $result = $resolver->resolve((string) $amount);

            $this->assertSame(
                $expected,
                $result['reward_amount'] ?? null,
                "Amount {$amount} resolved incorrectly."
            );
        }
    }

    public function test_the_result_carries_the_tier_lower_bound(): void
    {
        $this->seedTiers();

        $this->assertSame(
            ['reward_amount' => '300.00', 'tier_min_amount' => '20000.00'],
            (new RewardTierResolver())->resolve('25000.50')
        );
    }

    public function test_an_integer_amount_is_accepted(): void
    {
        $this->seedTiers();

        $this->assertSame('500.00', (new RewardTierResolver())->resolve(50000)['reward_amount']);
    }

    public function test_no_tiers_means_no_reward(): void
    {
        $this->assertNull((new RewardTierResolver())->resolve('75000'));
    }

    public function test_an_inactive_tier_is_ignored(): void
    {
        $this->seedTiers();

        RewardTier::query()->where('min_amount', '50000.00')->update(['is_active' => false]);

        $this->assertSame('400.00', (new RewardTierResolver())->resolve('60000')['reward_amount']);
    }

    public function test_a_zero_reward_tier_means_no_reward(): void
    {
        $this->seedTiers();

        RewardTier::query()->where('min_amount', '10000.00')->update(['reward_amount' => '0.00']);

        $this->assertNull((new RewardTierResolver())->resolve('15000'));
    }

    public function test_the_cap_is_enforced_even_if_a_tier_is_edited_higher(): void
    {
        $this->seedTiers();
        config(['rewards.max_reward' => '500']);

        RewardTier::query()->where('min_amount', '50000.00')->update(['reward_amount' => '900.00']);

        $this->assertSame('500.00', (new RewardTierResolver())->resolve('90000')['reward_amount']);
    }

    public function test_extra_decimals_are_truncated_never_rounded_up(): void
    {
        $this->seedTiers();

        $this->assertSame('200.00', (new RewardTierResolver())->resolve('19999.999')['reward_amount']);
        $this->assertSame('400.00', (new RewardTierResolver())->resolve('49999.9999')['reward_amount']);
    }

    public function test_invalid_input_returns_null(): void
    {
        $this->seedTiers();
        $resolver = new RewardTierResolver();

        foreach ([null, '', '  ', 'abc', '-5', '-20000', '1e5', '20,000', '₦20000', '20000.'] as $bad) {
            $this->assertNull($resolver->resolve($bad), 'Input '.var_export($bad, true).' should give no reward.');
        }
    }

    public function test_an_invalid_cap_gives_no_reward(): void
    {
        $tiers = [['min_amount' => '10000.00', 'reward_amount' => '200.00']];

        $this->assertNull(RewardTierResolver::pick($tiers, '15000', 'oops'));
    }

    public function test_pick_does_not_depend_on_tier_order(): void
    {
        $tiers = [
            ['min_amount' => '30000.00', 'reward_amount' => '400.00'],
            ['min_amount' => '10000.00', 'reward_amount' => '200.00'],
            ['min_amount' => '20000.00', 'reward_amount' => '300.00'],
        ];

        $this->assertSame('300.00', RewardTierResolver::pick($tiers, '25000', '500')['reward_amount']);
        $this->assertSame('400.00', RewardTierResolver::pick($tiers, '30000', '500')['reward_amount']);
        $this->assertNull(RewardTierResolver::pick($tiers, '9999.99', '500'));
    }

    public function test_resolving_writes_nothing(): void
    {
        $this->seedTiers();

        $tiers = RewardTier::query()->count();
        $audits = RewardTierAudit::query()->count();

        (new RewardTierResolver())->resolve('55000');

        $this->assertSame($tiers, RewardTier::query()->count());
        $this->assertSame($audits, RewardTierAudit::query()->count());
    }
}
