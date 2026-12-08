<?php

namespace Tests\Feature\Arbitrage;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicArbitrageInterestPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_is_public_and_has_the_form(): void
    {
        $this->get(route('arbitrage.interest'))
            ->assertOk()
            ->assertSee('Register your interest')
            ->assertSee('name="full_name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="whatsapp"', false)
            ->assertSee('name="website"', false)
            ->assertSee(route('arbitrage.interest.store'), false);
    }

    public function test_the_page_makes_no_return_promises(): void
    {
        $html = strtolower($this->get(route('arbitrage.interest'))->getContent());

        foreach (['guarantee', 'guaranteed', '%', 'per annum', 'roi', 'risk-free', 'risk free', 'double your'] as $word) {
            $this->assertStringNotContainsString($word, $html, "Forbidden wording found: {$word}");
        }
    }

    public function test_the_script_is_wired_and_stores_nothing_in_the_browser(): void
    {
        $js = file_get_contents(base_path('resources/js/arbitrage-interest.js'));
        $app = file_get_contents(base_path('resources/js/app.js'));

        $this->assertStringContainsString("import './arbitrage-interest';", $app);
        $this->assertStringNotContainsString('localStorage', $js);
        $this->assertStringNotContainsString('sessionStorage', $js);
    }
}
