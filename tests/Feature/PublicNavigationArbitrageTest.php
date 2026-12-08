<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNavigationArbitrageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['arbitrage.public_ready' => true]);
    }

    private function html(string $path): string
    {
        $response = $this->get($path);
        $response->assertOk();

        return $response->getContent();
    }

    public function test_the_arbitrage_link_is_in_the_header_the_mobile_menu_and_the_footer(): void
    {
        $href = 'href="'.route('arbitrage.interest').'"';

        foreach (['/about', '/arbitrage'] as $path) {
            $this->assertGreaterThanOrEqual(3, substr_count($this->html($path), $href), $path);
        }
    }

    public function test_the_link_is_highlighted_only_on_the_arbitrage_page(): void
    {
        $active = '/<a\s+href="[^"]*\/arbitrage"\s+class="text-sm transition font-semibold text-slate-950"/';

        $this->assertSame(1, preg_match($active, $this->html('/arbitrage')));
        $this->assertSame(0, preg_match($active, $this->html('/about')));
    }

    public function test_the_existing_links_are_still_there(): void
    {
        $html = $this->html('/about');

        foreach (['/', '/about', '/how-it-works', '/faq', '/contact'] as $path) {
            $this->assertStringContainsString('href="'.url($path).'"', $html, $path);
        }
    }
}
