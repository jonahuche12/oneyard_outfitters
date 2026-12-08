<?php

namespace Tests\Feature\Arbitrage;

use Tests\TestCase;

class ArbitrageKycReviewJsTest extends TestCase
{
    public function test_the_review_view_exposes_the_hooks_the_script_needs(): void
    {
        $view = file_get_contents(resource_path('views/arbitrage/kyc/review/show.blade.php'));

        foreach (['data-kyc-approve', 'data-seen-numbers', 'data-seen-id', 'data-kyc-hint', 'data-kyc-approve-button', 'data-kyc-file="id_document"'] as $hook) {
            $this->assertStringContainsString($hook, $view, $hook);
        }
    }

    public function test_the_script_is_registered_and_stores_nothing_in_the_browser(): void
    {
        $this->assertStringContainsString("./arbitrage/kyc-review.js", file_get_contents(resource_path('js/app.js')));

        $js = file_get_contents(resource_path('js/arbitrage/kyc-review.js'));
        foreach (['localStorage', 'sessionStorage', 'fetch(', 'XMLHttpRequest'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $js, $forbidden);
        }
    }
}
