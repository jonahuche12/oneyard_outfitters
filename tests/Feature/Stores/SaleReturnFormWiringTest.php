<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

class SaleReturnFormWiringTest extends TestCase
{
    public function test_the_sale_dialog_posts_returns_with_its_own_error_scope(): void
    {
        $v = file_get_contents(resource_path('views/stores/sales/partials/results.blade.php'));

        $this->assertStringContainsString("route('stores.sales.returns.store'", $v);
        $this->assertStringContainsString('name="_return"', $v);
        $this->assertStringContainsString('name="stock_sale_item_id"', $v);
        $this->assertStringContainsString('$paymentFailed = $saleFailed && ! $returnLine;', $v);
        $this->assertStringContainsString('$paymentFailed || $returnFailed', $v);
        $this->assertStringContainsString('data-submit-spinner', $v);
    }
}
