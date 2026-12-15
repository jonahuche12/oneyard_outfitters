<?php

namespace Tests\Feature\Rewards;

use Tests\TestCase;

class RewardClaimNetworkHighlightTest extends TestCase
{
    public function test_network_picker_has_a_scoped_selected_state_and_unchanged_field(): void
    {
        $view = file_get_contents(resource_path('views/rewards/claim/show.blade.php'));

        $this->assertStringContainsString('name="network"', $view);
        $this->assertStringContainsString("@checked(old('network') === \$key)", $view);
        $this->assertStringContainsString('.oy-net-choice input:checked + .oy-net-card', $view);
        $this->assertStringContainsString('oy-net-check', $view);
        $this->assertStringNotContainsString('peer-checked:bg-indigo-50', $view);
    }
}
