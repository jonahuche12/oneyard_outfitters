<?php

namespace Tests\Feature\Stores;

use App\Models\StockMovement;
use App\Support\Stores\StockAuditDue;
use App\Support\Stores\StoreDashboardMetrics;
use App\Support\Stores\StoreStockAccountability;
use ReflectionClass;
use Tests\TestCase;

class SaleReturnMovementTypeTest extends TestCase
{
    public function test_the_type_is_registered_on_the_movement_model(): void
    {
        $this->assertContains(StockMovement::TYPE_SALE_RETURN_IN, StockMovement::TYPES);
        $this->assertSame('sale_return_in', StockMovement::TYPE_SALE_RETURN_IN);
    }

    public function test_accountability_counts_it_as_stock_received(): void
    {
        $c = (new ReflectionClass(StoreStockAccountability::class))->getConstants();
        $this->assertContains('sale_return_in', $c['RECEIVED']);
        $this->assertNotContains('sale_return_in', $c['SOLD']);
        $this->assertNotContains('sale_return_in', $c['SENT_OUT']);
    }

    public function test_the_audit_counts_it_as_an_addition_not_a_sale(): void
    {
        $c = (new ReflectionClass(StockAuditDue::class))->getConstants();
        $this->assertContains('sale_return_in', $c['ADDITIONS']);
        $this->assertNotContains('sale_return_in', $c['SOLD']);
    }

    public function test_the_dashboard_labels_it_as_an_in_movement(): void
    {
        foreach ((new ReflectionClass(StoreDashboardMetrics::class))->getConstants() as $value) {
            if (is_array($value) && isset($value['sale_out'])) {
                $this->assertSame(['Returned by customer', 'in'], $value['sale_return_in']);
                return;
            }
        }
        $this->fail('Movement label map not found as a class constant.');
    }
}
