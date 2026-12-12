<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

/**
 * The review dialog must use the amounts loaded from the server. Reading the
 * formatted text on the card ("₦75,800.00") and converting it to a number gives NaN.
 */
class RemittanceReviewScriptTest extends TestCase
{
    public function test_the_review_dialog_uses_loaded_records_not_card_text(): void
    {
        $js = file_get_contents(base_path('resources/js/stores/remittances.js'));

        $this->assertStringContainsString('queueRecords', $js);
        $this->assertStringNotContainsString("find('dl.grid dd')", $js);
        $this->assertStringNotContainsString("replace('Business date: '", $js);
    }
}
