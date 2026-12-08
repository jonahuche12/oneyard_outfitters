<?php

namespace Tests\Feature\Arbitrage;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArbitrageTermsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_terms_page_is_public_and_shows_the_version_and_draft_notice(): void
    {
        config(['arbitrage.terms_version' => 'draft-1']);

        $this->get(route('arbitrage.terms'))
            ->assertOk()
            ->assertSee('Version draft-1')
            ->assertSee('not been reviewed by a lawyer')
            ->assertSee('no guaranteed returns');
    }

    public function test_the_draft_notice_disappears_for_a_final_version(): void
    {
        config(['arbitrage.terms_version' => 'v1']);

        $this->get(route('arbitrage.terms'))->assertOk()->assertDontSee('not been reviewed by a lawyer');
    }
}
