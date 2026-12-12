<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

class SalesIconLayoutTest extends TestCase
{
    public function test_hero_icons_share_one_row_with_record_sale(): void
    {
        $src = file_get_contents(resource_path('views/stores/sales/index.blade.php'));
        $start = strpos($src, 'data-sales-actions');
        $this->assertNotFalse($start);
        $row = substr($src, $start, strpos($src, 'Record sale', $start) - $start);
        $this->assertStringContainsString("pdf-range-sales", $row);
        $this->assertStringContainsString("pdf-range-outstanding", $row);
    }

    public function test_card_icon_sits_beside_the_view_button(): void
    {
        $src = file_get_contents(resource_path('views/stores/sales/partials/results.blade.php'));
        $start = strpos($src, 'data-sale-card-actions');
        $this->assertNotFalse($start);
        $block = substr($src, $start, 1800);
        $this->assertStringContainsString('data-sale-pdf-link', $block);
        $this->assertStringContainsString('View details / payment', $block);
    }
}
