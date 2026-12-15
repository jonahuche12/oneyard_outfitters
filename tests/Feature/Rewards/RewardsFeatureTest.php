<?php

namespace Tests\Feature\Rewards;

use App\Models\RewardSetting;
use App\Support\Rewards\RewardsFeature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_uses_the_env_default_when_nothing_is_saved(): void
    {
        config(['rewards.enabled' => true]);
        $this->assertTrue(RewardsFeature::enabled());

        config(['rewards.enabled' => false]);
        $this->assertFalse(RewardsFeature::enabled());
    }

    public function test_a_saved_off_overrides_an_env_on(): void
    {
        config(['rewards.enabled' => true]);
        RewardSetting::query()->create(['name' => RewardsFeature::SETTING, 'value' => '0']);

        $this->assertFalse(RewardsFeature::enabled());
    }

    public function test_a_saved_on_overrides_an_env_off(): void
    {
        config(['rewards.enabled' => false]);
        RewardSetting::query()->create(['name' => RewardsFeature::SETTING, 'value' => '1']);

        $this->assertTrue(RewardsFeature::enabled());
    }

    public function test_the_saved_value_follows_later_changes(): void
    {
        config(['rewards.enabled' => false]);
        $row = RewardSetting::query()->create(['name' => RewardsFeature::SETTING, 'value' => '1']);
        $this->assertTrue(RewardsFeature::enabled());

        $row->update(['value' => '0']);
        $this->assertFalse(RewardsFeature::enabled());
    }
}
