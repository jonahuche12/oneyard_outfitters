<?php

namespace Tests\Feature\Arbitrage;

use Tests\TestCase;

class ArbitrageTermsContentTest extends TestCase
{
    public function test_the_terms_keep_the_product_rules_and_the_three_day_notice(): void
    {
        $this->get(route('arbitrage.terms'))
            ->assertOk()
            ->assertSee('15% of that total')
            ->assertSee('yearly ceiling of 30%')
            ->assertSee('at least three (3) days')
            ->assertSee('three (3) calendar days')
            ->assertSee('42 Etche Road')
            ->assertSee('contact@oneyardoutfitters.com')
            ->assertDontSee('14/30');
    }

    public function test_open_items_stay_visible_until_they_are_supplied(): void
    {
        $this->get(route('arbitrage.terms'))
            ->assertSee('[insert agreed city, Nigeria]', false)
            ->assertSee('Draft.', false);
    }
}
