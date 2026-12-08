<?php

namespace Tests\Feature\Arbitrage;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArbitrageInterestLoginLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_links_existing_partners_to_login(): void
    {
        $html = $this->get(route('arbitrage.interest'))->assertOk()->getContent();

        $this->assertStringContainsString('Already a partner? Log in', $html);
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'href="'.route('login').'"'));
    }
}
