<?php

namespace Tests\Feature\Stores;

use App\Models\StorePool;
use App\Models\StorePoolCycle;
use App\Models\StorePoolCycleDay;
use App\Models\StorePoolShare;
use App\Models\StaffWalletEntry;
use App\Models\Store;
use App\Models\StoreReserveEntry;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class StorePoolSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('store_pool_cycles', [
            'id', 'store_id', 'cycle_number', 'start_date', 'end_date', 'status',
        ]));
        $this->assertTrue(Schema::hasColumns('store_pool_cycle_days', [
            'id', 'store_pool_cycle_id', 'store_daily_cash_record_id', 'business_date',
        ]));
        $this->assertTrue(Schema::hasColumns('store_pools', [
            'id', 'store_pool_cycle_id', 'store_id', 'net_profit', 'rate', 'capped_amount',
            'performance_factor', 'pool_amount', 'reserve_amount', 'staff_amount', 'status',
            'hold_reasons', 'snapshot', 'finalized_by', 'finalized_at',
        ]));
        $this->assertTrue(Schema::hasColumns('store_pool_shares', [
            'id', 'store_pool_id', 'user_id', 'role', 'points', 'amount',
        ]));
        $this->assertTrue(Schema::hasColumns('store_reserve_entries', [
            'id', 'store_id', 'type', 'amount', 'store_pool_id', 'reverses_entry_id', 'reason', 'created_by',
        ]));
        $this->assertTrue(Schema::hasColumn('staff_wallet_entries', 'store_pool_share_id'));
    }

    public function test_required_unique_indexes_exist(): void
    {
        $unique = fn (string $table) => collect(Schema::getIndexes($table))
            ->where('unique', true)->pluck('name');

        $this->assertTrue($unique('store_pool_cycles')->contains('store_pool_cycles_store_number_unique'));
        $this->assertTrue($unique('store_pool_cycle_days')->contains('store_pool_cycle_days_record_unique'));
        $this->assertTrue($unique('store_pools')->contains('store_pools_cycle_unique'));
        $this->assertTrue($unique('store_pool_shares')->contains('store_pool_shares_pool_user_unique'));
        $this->assertTrue($unique('store_reserve_entries')->contains('store_reserve_entries_pool_type_unique'));
    }

    public function test_config_defaults(): void
    {
        $this->assertSame(6, config('stores.pool_cycle_days'));
        $this->assertSame(0.05, config('stores.pool_rate'));
        $this->assertSame(15000.0, config('stores.pool_cap'));
        $this->assertSame(0.30, config('stores.pool_reserve_share'));
        $this->assertSame(1.5, config('stores.pool_coordinator_weight'));
        $this->assertSame(0.40, config('stores.pool_coordinator_ceiling'));
        $this->assertArrayHasKey('pool_cutover_date', config('stores'));
    }

    public function test_store_bonus_type_fits_the_wallet_column(): void
    {
        $this->assertSame('store_bonus', StaffWalletEntry::TYPE_STORE_BONUS);
        $this->assertLessThanOrEqual(20, strlen(StaffWalletEntry::TYPE_STORE_BONUS));
    }

    public function test_cycle_number_is_unique_per_store(): void
    {
        $store = $this->store();
        $this->cycle($store, 1);

        $this->expectException(QueryException::class);
        $this->cycle($store, 1);
    }

    public function test_a_closed_day_can_count_toward_only_one_cycle(): void
    {
        $store = $this->store();
        $user = User::factory()->create();
        $record = $store->dailyCashRecords()->create([
            'business_date' => '2026-12-01',
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'opened_by' => $user->id,
        ]);
        $first = $this->cycle($store, 1);
        $second = $this->cycle($store, 2);

        StorePoolCycleDay::query()->create([
            'store_pool_cycle_id' => $first->id,
            'store_daily_cash_record_id' => $record->id,
            'business_date' => '2026-12-01',
        ]);

        $this->expectException(QueryException::class);
        StorePoolCycleDay::query()->create([
            'store_pool_cycle_id' => $second->id,
            'store_daily_cash_record_id' => $record->id,
            'business_date' => '2026-12-01',
        ]);
    }

    public function test_cycle_days_shares_and_reserve_entries_are_append_only(): void
    {
        $store = $this->store();
        $user = User::factory()->create();
        $pool = $this->pool($store);

        $share = StorePoolShare::query()->create([
            'store_pool_id' => $pool->id,
            'user_id' => $user->id,
            'role' => StorePoolShare::ROLE_COORDINATOR,
            'points' => '1.5000',
            'amount' => '100.00',
        ]);
        $entry = StoreReserveEntry::query()->create([
            'store_id' => $store->id,
            'type' => StoreReserveEntry::TYPE_CREDIT,
            'amount' => '30.00',
            'store_pool_id' => $pool->id,
        ]);

        foreach ([$share, $entry] as $row) {
            try {
                $row->update(['amount' => '1.00']);
                $this->fail('Update must be refused.');
            } catch (LogicException) {
                $this->assertTrue(true);
            }

            try {
                $row->delete();
                $this->fail('Delete must be refused.');
            } catch (LogicException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_a_user_has_one_share_per_pool(): void
    {
        $store = $this->store();
        $user = User::factory()->create();
        $pool = $this->pool($store);
        $row = [
            'store_pool_id' => $pool->id,
            'user_id' => $user->id,
            'role' => StorePoolShare::ROLE_ASSISTANT,
            'points' => '1.0000',
            'amount' => '10.00',
        ];
        StorePoolShare::query()->create($row);

        $this->expectException(QueryException::class);
        StorePoolShare::query()->create($row);
    }

    public function test_a_pool_credits_its_reserve_only_once(): void
    {
        $store = $this->store();
        $pool = $this->pool($store);
        $row = [
            'store_id' => $store->id,
            'type' => StoreReserveEntry::TYPE_CREDIT,
            'amount' => '30.00',
            'store_pool_id' => $pool->id,
        ];
        StoreReserveEntry::query()->create($row);

        $this->expectException(QueryException::class);
        StoreReserveEntry::query()->create($row);
    }

    public function test_reserve_balance_is_derived_and_spends_are_not_pool_linked(): void
    {
        $store = $this->store();
        $pool = $this->pool($store);
        StoreReserveEntry::query()->create([
            'store_id' => $store->id, 'type' => 'credit', 'amount' => '300.00', 'store_pool_id' => $pool->id,
        ]);
        StoreReserveEntry::query()->create([
            'store_id' => $store->id, 'type' => 'spend', 'amount' => '-120.00', 'reason' => 'Rent',
        ]);
        StoreReserveEntry::query()->create([
            'store_id' => $store->id, 'type' => 'spend', 'amount' => '-30.00', 'reason' => 'Power',
        ]);

        $this->assertSame('150.00', StoreReserveEntry::balanceFor($store));
    }

    public function test_cycles_and_pools_cannot_be_deleted(): void
    {
        $store = $this->store();
        $pool = $this->pool($store);

        foreach ([$pool, $pool->cycle] as $row) {
            try {
                $row->delete();
                $this->fail('Delete must be refused.');
            } catch (LogicException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_wallet_share_link_is_unique(): void
    {
        $store = $this->store();
        $user = User::factory()->create();
        $pool = $this->pool($store);
        $share = StorePoolShare::query()->create([
            'store_pool_id' => $pool->id,
            'user_id' => $user->id,
            'role' => StorePoolShare::ROLE_COORDINATOR,
            'points' => '1.5000',
            'amount' => '50.00',
        ]);

        $entry = [
            'user_id' => $user->id,
            'type' => StaffWalletEntry::TYPE_STORE_BONUS,
            'amount' => '50.00',
            'store_pool_share_id' => $share->id,
        ];
        StaffWalletEntry::query()->create($entry);

        $this->expectException(QueryException::class);
        StaffWalletEntry::query()->create($entry);
    }

    private function store(): Store
    {
        return Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
    }

    private function cycle(Store $store, int $number): StorePoolCycle
    {
        return StorePoolCycle::query()->create([
            'store_id' => $store->id,
            'cycle_number' => $number,
            'start_date' => '2026-12-01',
        ]);
    }

    private function pool(Store $store): StorePool
    {
        return StorePool::query()->create([
            'store_pool_cycle_id' => $this->cycle($store, 1)->id,
            'store_id' => $store->id,
            'net_profit' => '1000.00',
            'rate' => '0.0500',
            'capped_amount' => '50.00',
            'performance_factor' => '1.0000',
            'pool_amount' => '50.00',
            'reserve_amount' => '15.00',
            'staff_amount' => '35.00',
            'snapshot' => ['source' => 'test'],
        ]);
    }
}
