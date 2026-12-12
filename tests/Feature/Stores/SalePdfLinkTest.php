<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

class SalePdfLinkTest extends TestCase
{
    public function test_the_results_partial_links_each_sale_to_its_own_statement(): void
    {
        $view = file_get_contents(resource_path('views/stores/sales/partials/results.blade.php'));

        $this->assertSame(3, substr_count($view, "route('stores.sales.sale.pdf'"));
        $this->assertSame(3, substr_count($view, 'data-sale-pdf-link'));
        $this->assertStringContainsString("'store' => \$store, 'sale' => \$sale", $view);
    }
}
