<?php

namespace Tests\Feature\Stock;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class StockIndexBackLinkTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    public function test_the_back_button_goes_to_the_coordinators_own_store(): void
    {
        [$store, $coordinator] = $this->rewardStore();

        $html = $this->actingAs($coordinator)->get(route('stock.index'))->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<a href="([^"]+)"[^>]*>\s*<svg.*?<\/svg>\s*Back to Store/s', $html, $m));
        $this->assertSame(route('stores.show', $store), $m[1]);
    }
}
