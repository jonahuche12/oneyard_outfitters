<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageCompanyEntry;
use App\Models\ArbitrageCycle;
use App\Models\ArbitragePool;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArbitrageRulesSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_COLUMNS = [
        'rules_version', 'elapsed_days', 'overdue_debts', 'pool_before_cap',
        'return_cap', 'excess_amount', 'cover_ratio', 'cover_ack_by', 'cover_ack_reason',
    ];

    private function pool(array $extra = [], int $number = 1): ArbitragePool
    {
        $finalizer = User::factory()->create();

        $cycle = ArbitrageCycle::query()->create([
            'cycle_number' => $number,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-08',
            'status' => ArbitrageCycle::STATUS_FINALIZED,
        ]);

        return ArbitragePool::query()->create(array_merge([
            'arbitrage_cycle_id' => $cycle->id,
            'total_net_profit' => '1000.00',
            'rate' => '0.0500',
            'pool_amount' => '50.00',
            'total_principal' => '1000.00',
            'distributed_amount' => '50.00',
            'remainder_amount' => '0.00',
            'snapshot' => [],
            'finalized_by' => $finalizer->id,
            'finalized_at' => now(),
        ], $extra));
    }

    public function test_the_new_columns_exist_and_are_all_nullable(): void
    {
        $this->assertTrue(Schema::hasColumns('arbitrage_pools', self::NEW_COLUMNS));

        $nullable = collect(Schema::getColumns('arbitrage_pools'))->pluck('nullable', 'name');

        foreach (self::NEW_COLUMNS as $column) {
            $this->assertTrue((bool) $nullable[$column], $column.' should be nullable so old pools stay valid.');
        }
    }

    public function test_a_pool_written_the_old_way_still_works_and_has_empty_rule_fields(): void
    {
        $pool = $this->pool()->fresh();

        foreach (self::NEW_COLUMNS as $column) {
            $this->assertNull($pool->{$column}, $column);
        }

        $this->assertSame('50.00', (string) $pool->pool_amount);
    }

    public function test_the_rule_fields_are_stored_and_cast(): void
    {
        $approver = User::factory()->create();

        $pool = $this->pool([
            'rules_version' => '2026-12',
            'elapsed_days' => 7,
            'overdue_debts' => '400.00',
            'pool_before_cap' => '150.00',
            'return_cap' => '28.77',
            'excess_amount' => '121.23',
            'cover_ratio' => '1.2500',
            'cover_ack_by' => $approver->id,
            'cover_ack_reason' => 'Cash is held at head office.',
        ])->fresh();

        $this->assertSame('2026-12', $pool->rules_version);
        $this->assertSame(7, $pool->elapsed_days);
        $this->assertSame('400.00', (string) $pool->overdue_debts);
        $this->assertSame('150.00', (string) $pool->pool_before_cap);
        $this->assertSame('28.77', (string) $pool->return_cap);
        $this->assertSame('121.23', (string) $pool->excess_amount);
        $this->assertSame('1.2500', (string) $pool->cover_ratio);
        $this->assertSame($approver->id, $pool->cover_ack_by);
        $this->assertSame('Cover is held at head office.' === $pool->cover_ack_reason, false);
        $this->assertSame('Cash is held at head office.', $pool->cover_ack_reason);
    }

    public function test_a_pool_can_have_one_remainder_and_one_cap_excess_entry_but_not_two_of_either(): void
    {
        $pool = $this->pool();

        ArbitrageCompanyEntry::query()->create([
            'type' => ArbitrageCompanyEntry::TYPE_POOL_REMAINDER,
            'amount' => '0.03',
            'arbitrage_pool_id' => $pool->id,
        ]);
        ArbitrageCompanyEntry::query()->create([
            'type' => ArbitrageCompanyEntry::TYPE_CAP_EXCESS,
            'amount' => '121.23',
            'arbitrage_pool_id' => $pool->id,
        ]);

        $this->assertSame('cap_excess', ArbitrageCompanyEntry::TYPE_CAP_EXCESS);
        $this->assertSame('121.26', ArbitrageCompanyEntry::exactBalance());

        $this->expectException(QueryException::class);
        ArbitrageCompanyEntry::query()->create([
            'type' => ArbitrageCompanyEntry::TYPE_CAP_EXCESS,
            'amount' => '1.00',
            'arbitrage_pool_id' => $pool->id,
        ]);
    }

    public function test_the_acknowledging_user_must_exist(): void
    {
        $this->expectException(QueryException::class);

        $this->pool(['cover_ack_by' => 999999]);
    }
}
