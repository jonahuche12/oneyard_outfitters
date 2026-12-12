<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

class SaleDisposeWiringTest extends TestCase
{
    public function test_disposal_dialog_is_wired_with_its_own_error_scope(): void
    {
        $page = file_get_contents(resource_path('views/stores/sales/index.blade.php'));
        $part = file_get_contents(resource_path('views/stores/sales/partials/dispose-returned.blade.php'));
        $panel = file_get_contents(app_path('Support/Stores/StoreReturnsPanel.php'));

        $this->assertStringContainsString('partials.dispose-returned', $page);
        $this->assertStringContainsString("! old('_dispose')", $page);
        $this->assertStringContainsString("route('stores.sales.returns.dispose'", $part);
        $this->assertStringContainsString('name="_dispose"', $part);
        $this->assertStringContainsString("['isCoordinator']", $part);
        $this->assertStringContainsString('data-submit-spinner', $part);
        $this->assertStringContainsString('TYPE_SALE_RETURN_WRITE_OFF', $panel);
    }
}
