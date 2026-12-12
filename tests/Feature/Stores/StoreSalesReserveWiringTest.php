<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

/** Guards the exact failure where the card existed but no page supplied its data. */
class StoreSalesReserveWiringTest extends TestCase
{
    public function test_both_sales_pages_supply_the_daily_reserve(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/StoreSalesController.php'));

        $this->assertSame(2, substr_count($source, "'dailyReserve' =>"));
        $this->assertSame(2, substr_count($source, 'StoreDailyReserveData::forStore($store)'));
        $this->assertSame(2, substr_count($source, "'viewStore', [\\App\\Models\\StoreDailyReserve::class, \$store]"));
    }

    public function test_the_sales_view_includes_the_card(): void
    {
        $view = file_get_contents(resource_path('views/stores/sales/index.blade.php'));

        $this->assertStringContainsString("stores.sales.partials.reserve-card", $view);
    }
}
