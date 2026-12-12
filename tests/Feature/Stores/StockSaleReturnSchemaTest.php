<?php

namespace Tests\Feature\Stores;

use App\Models\StockSaleReturn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class StockSaleReturnSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('stock_sale_returns', [
            'store_id', 'stock_item_id', 'stock_sale_id', 'stock_sale_item_id', 'quantity', 'unit_price',
            'return_value', 'unit_cost', 'customer_name', 'customer_phone', 'balance_applied',
            'refundable_amount', 'refunded_amount', 'refund_method', 'store_debt_id', 'condition',
            'reason', 'store_daily_cash_record_id', 'created_by', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('stock_sale_returns', 'updated_at'));
    }

    public function test_sale_links_are_nullable_for_quick_returns(): void
    {
        $nullable = collect(Schema::getColumns('stock_sale_returns'))->keyBy('name')
            ->map(fn ($c) => $c['nullable']);

        foreach (['stock_sale_id', 'stock_sale_item_id', 'store_debt_id', 'customer_name', 'customer_phone'] as $col) {
            $this->assertTrue($nullable[$col], $col.' must be nullable');
        }
        $this->assertFalse($nullable['store_id']);
        $this->assertFalse($nullable['reason']);
    }

    public function test_returns_are_append_only(): void
    {
        $model = new StockSaleReturn();
        $model->exists = true;

        $this->expectException(LogicException::class);
        $model->fireModelEvent('updating');
        $model->save();
    }
}
