<?php

namespace Tests\Feature\Stock;

use App\Models\StockAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class StockAuditSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_audits_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('stock_audits'));

        $this->assertTrue(Schema::hasColumns('stock_audits', [
            'id', 'stock_item_id', 'store_id', 'expected_quantity',
            'counted_quantity', 'variance', 'tolerance', 'result',
            'due_reason', 'note', 'audited_by', 'audited_at',
            'business_date', 'created_at', 'updated_at',
        ]));
    }

    public function test_note_is_nullable_and_required_columns_are_not(): void
    {
        $columns = collect(Schema::getColumns('stock_audits'))->keyBy('name');

        $this->assertTrue($columns['note']['nullable']);
        foreach (['expected_quantity', 'counted_quantity', 'variance', 'tolerance', 'result', 'due_reason', 'audited_by', 'audited_at', 'business_date'] as $name) {
            $this->assertFalse($columns[$name]['nullable'], "{$name} must be NOT NULL");
        }
    }

    public function test_lookup_indexes_exist(): void
    {
        $names = collect(Schema::getIndexes('stock_audits'))->pluck('name')->all();

        $this->assertContains('stock_audits_item_store_date_index', $names);
        $this->assertContains('stock_audits_store_date_index', $names);
        $this->assertContains('stock_audits_store_result_index', $names);
    }

    public function test_audit_points_at_a_stock_level_and_a_user(): void
    {
        $keys = collect(Schema::getForeignKeys('stock_audits'));

        $level = $keys->first(fn ($key) => $key['foreign_table'] === 'stock_levels');
        $this->assertNotNull($level, 'composite foreign key to stock_levels is missing');

        $columns = $level['columns'];
        sort($columns);
        $this->assertSame(['stock_item_id', 'store_id'], $columns);

        $this->assertNotNull(
            $keys->first(fn ($key) => $key['foreign_table'] === 'users' && $key['columns'] === ['audited_by'])
        );
    }

    public function test_audits_are_append_only(): void
    {
        $audit = new StockAudit();
        $audit->exists = true;
        $audit->variance = '1.000';

        try {
            $audit->save();
            $this->fail('Updating an audit should throw.');
        } catch (LogicException $e) {
            $this->assertSame('Stock audits are append-only.', $e->getMessage());
        }

        $this->expectException(LogicException::class);
        $audit->delete();
    }

    public function test_surplus_and_shortage_helpers(): void
    {
        $short = new StockAudit(['variance' => '-4.500']);
        $this->assertFalse($short->isSurplus());
        $this->assertSame('4.500', $short->shortage());

        $over = new StockAudit(['variance' => '2.000']);
        $this->assertTrue($over->isSurplus());
        $this->assertSame('0.000', $over->shortage());

        $exact = new StockAudit(['variance' => '0.000']);
        $this->assertFalse($exact->isSurplus());
        $this->assertSame('0.000', $exact->shortage());
    }
}
