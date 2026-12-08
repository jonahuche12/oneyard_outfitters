<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\RecordArbitrageKycView;
use Tests\TestCase;

/**
 * Guards: KYC no longer collects or reveals a payout account.
 */
class ArbitrageKycPayoutRemovedTest extends TestCase
{
    public function test_a_payout_account_cannot_be_revealed(): void
    {
        $this->assertNotContains('payout_account', RecordArbitrageKycView::WHAT);
    }

    public function test_the_review_screen_does_not_mention_a_payout_account(): void
    {
        $view = file_get_contents(resource_path('views/arbitrage/kyc/review/show.blade.php'));

        $this->assertStringNotContainsString('payout', $view);
        $this->assertStringNotContainsString('bankName', $view);
    }

    public function test_the_reveal_route_only_allows_identity_numbers(): void
    {
        $routes = file_get_contents(base_path('routes/web.php'));

        $this->assertStringContainsString("->where('what', 'identity_numbers')", $routes);
        $this->assertStringNotContainsString('identity_numbers|payout_account', $routes);
    }
}
