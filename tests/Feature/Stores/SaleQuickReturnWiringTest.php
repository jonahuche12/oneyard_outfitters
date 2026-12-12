<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

class SaleQuickReturnWiringTest extends TestCase
{
    public function test_the_sales_page_has_a_quick_return_dialog_with_its_own_error_scope(): void
    {
        $page = file_get_contents(resource_path('views/stores/sales/index.blade.php'));
        $part = file_get_contents(resource_path('views/stores/sales/partials/quick-return.blade.php'));

        $this->assertStringContainsString("partials.quick-return", $page);
        $this->assertStringContainsString("! old('_quick')", $page);
        $this->assertStringContainsString("route('stores.sales.returns.store'", $part);
        $this->assertStringContainsString('name="_quick"', $part);
        $this->assertStringContainsString('name="customer_phone" required', $part);
        $this->assertStringContainsString('data-submit-spinner', $part);
        $this->assertStringNotContainsString('name="stock_sale_item_id"', $part);
    }
}
