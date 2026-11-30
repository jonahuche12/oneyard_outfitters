<?php

namespace Tests\Feature\Stores;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreCreditTermsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_page_is_public_and_shows_the_version_and_configured_values(): void
    {
        config([
            'stores.credit_terms_version' => 'v1-2026-12',
            'stores.credit_late_grace_days' => 7,
            'stores.credit_late_charge_percent' => 4.5,
        ]);

        $this->get(route('store-credit.terms'))
            ->assertOk()
            ->assertSee('Store credit terms and conditions')
            ->assertSee('Version v1-2026-12')
            ->assertSee('7 days after the due date', false)
            ->assertSee('4.5%')
            ->assertSee('civil claim')
            ->assertDontSee('Do not rely on them');
    }

    public function test_draft_versions_show_the_draft_notice(): void
    {
        config(['stores.credit_terms_version' => 'draft-1']);

        $this->get(route('store-credit.terms'))->assertOk()->assertSee('Do not rely on them');

        config(['stores.credit_terms_version' => 'placeholder-1']);

        $this->get(route('store-credit.terms'))->assertOk()->assertSee('Do not rely on them');
    }

    public function test_terms_route_is_not_swallowed_by_the_token_route(): void
    {
        $this->get('/credit-offers/terms')->assertOk();
        $this->get('/credit-offers/'.str_repeat('a', 48))->assertNotFound();
    }
}
