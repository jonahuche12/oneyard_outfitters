<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

class StoreReserveBadgeTest extends TestCase
{
    public function test_the_reserve_is_a_compact_badge_row(): void
    {
        $view = file_get_contents(resource_path('views/stores/sales/partials/reserve-card.blade.php'));

        $this->assertStringContainsString('data-reserve-badges', $view);
        $this->assertStringContainsString('confirmed_total', $view);
        foreach (['Recent days', 'Waiting for transfer', 'Finance transfers it'] as $gone) {
            $this->assertStringNotContainsString($gone, $view);
        }
    }

    public function test_the_data_class_supplies_a_confirmed_total(): void
    {
        $src = file_get_contents(app_path('Support/Stores/StoreDailyReserveData.php'));

        $this->assertStringContainsString("'confirmed_total' => \$confirmed", $src);
        $this->assertStringContainsString('STATUS_CONFIRMED', $src);
    }
}
