<?php

namespace Tests\Feature\Arbitrage;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArbitragePublicReadyFlagTest extends TestCase
{
    use RefreshDatabase;

    public function test_while_not_ready_the_page_is_a_draft_and_the_link_is_hidden(): void
    {
        config(['arbitrage.public_ready' => false]);

        $this->get(route('arbitrage.interest'))
            ->assertOk()
            ->assertSee('Draft: not yet publicly offered')
            ->assertSee('How your capital is recorded');
        $this->get('/')->assertOk()->assertDontSee(route('arbitrage.interest'), false);
    }

    public function test_when_ready_the_draft_notice_goes_and_the_link_shows(): void
    {
        config(['arbitrage.public_ready' => true]);

        $this->get(route('arbitrage.interest'))->assertOk()->assertDontSee('Draft: not yet publicly offered');
        $this->get('/')->assertOk()->assertSee(route('arbitrage.interest'), false);
    }
}
