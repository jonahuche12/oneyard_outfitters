<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageCompanyEntry;
use App\Models\ArbitragePrincipalEntry;
use App\Models\StaffWalletEntry;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class ArbitrageSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    private function cycle(int $number = 1): int
    {
        return DB::table('arbitrage_cycles')->insertGetId([
            'cycle_number' => $number,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-08',
            'status' => 'finalized',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function pool(int $cycleId, int $finalizerId): int
    {
        return DB::table('arbitrage_pools')->insertGetId([
            'arbitrage_cycle_id' => $cycleId,
            'total_net_profit' => '1000.00',
            'rate' => '0.0500',
            'pool_amount' => '50.00',
            'total_principal' => '1000.00',
            'distributed_amount' => '50.00',
            'remainder_amount' => '0.00',
            'snapshot' => json_encode([]),
            'finalized_by' => $finalizerId,
            'finalized_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function share(int $poolId, int $userId): int
    {
        return DB::table('arbitrage_pool_shares')->insertGetId([
            'arbitrage_pool_id' => $poolId,
            'user_id' => $userId,
            'principal' => '1000.00',
            'amount' => '50.00',
            'created_at' => now(),
        ]);
    }

    private function deposit(int $userId, int $submitterId): int
    {
        return DB::table('arbitrage_deposits')->insertGetId([
            'user_id' => $userId,
            'amount' => '1000.00',
            'method' => 'bank_transfer',
            'status' => 'confirmed',
            'submitted_by' => $submitterId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_tables_and_key_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('arbitrage_partners', ['user_id', 'status', 'terms_version', 'terms_accepted_at']));
        $this->assertTrue(Schema::hasColumns('arbitrage_deposits', ['user_id', 'amount', 'method', 'status', 'submitted_by', 'reviewed_by', 'reviewed_at', 'reject_reason', 'effective_after']));
        $this->assertTrue(Schema::hasColumns('arbitrage_principal_entries', ['user_id', 'type', 'amount', 'effective_after', 'arbitrage_deposit_id', 'wallet_entry_id']));
        $this->assertTrue(Schema::hasColumns('arbitrage_cycles', ['cycle_number', 'start_date', 'end_date', 'status']));
        $this->assertTrue(Schema::hasColumns('arbitrage_cycle_days', ['arbitrage_cycle_id', 'business_date']));
        $this->assertTrue(Schema::hasColumns('arbitrage_cycle_store_profits', ['arbitrage_cycle_id', 'store_id', 'net_profit', 'closed_days']));
        $this->assertTrue(Schema::hasColumns('arbitrage_pools', ['arbitrage_cycle_id', 'total_net_profit', 'pool_amount', 'total_principal', 'distributed_amount', 'remainder_amount', 'snapshot', 'finalized_by']));
        $this->assertTrue(Schema::hasColumns('arbitrage_pool_shares', ['arbitrage_pool_id', 'user_id', 'principal', 'amount']));
        $this->assertTrue(Schema::hasColumns('arbitrage_company_entries', ['type', 'amount', 'arbitrage_pool_id']));
        $this->assertTrue(Schema::hasColumn('staff_wallet_entries', 'arbitrage_pool_share_id'));
    }

    public function test_one_partner_profile_per_user(): void
    {
        $user = $this->user();
        $row = ['user_id' => $user->id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()];

        DB::table('arbitrage_partners')->insert($row);

        $this->expectException(QueryException::class);
        DB::table('arbitrage_partners')->insert($row);
    }

    public function test_cycle_numbers_are_unique(): void
    {
        $this->cycle(1);

        $this->expectException(QueryException::class);
        $this->cycle(1);
    }

    public function test_a_business_date_belongs_to_one_cycle_only(): void
    {
        $first = $this->cycle(1);
        $second = $this->cycle(2);

        DB::table('arbitrage_cycle_days')->insert([
            'arbitrage_cycle_id' => $first, 'business_date' => '2026-12-01', 'created_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        DB::table('arbitrage_cycle_days')->insert([
            'arbitrage_cycle_id' => $second, 'business_date' => '2026-12-01', 'created_at' => now(),
        ]);
    }

    public function test_one_pool_per_cycle(): void
    {
        $admin = $this->user();
        $cycle = $this->cycle();
        $this->pool($cycle, $admin->id);

        $this->expectException(QueryException::class);
        $this->pool($cycle, $admin->id);
    }

    public function test_one_share_per_partner_per_pool(): void
    {
        $admin = $this->user();
        $partner = $this->user();
        $pool = $this->pool($this->cycle(), $admin->id);
        $this->share($pool, $partner->id);

        $this->expectException(QueryException::class);
        $this->share($pool, $partner->id);
    }

    public function test_one_company_entry_per_type_per_pool(): void
    {
        $admin = $this->user();
        $pool = $this->pool($this->cycle(), $admin->id);
        $data = [
            'type' => ArbitrageCompanyEntry::TYPE_POOL_REMAINDER,
            'amount' => '0.03',
            'arbitrage_pool_id' => $pool,
            'reason' => 'Cent remainder',
        ];

        ArbitrageCompanyEntry::query()->create($data);

        $this->expectException(QueryException::class);
        ArbitrageCompanyEntry::query()->create($data);
    }

    public function test_a_deposit_creates_at_most_one_principal_entry(): void
    {
        $partner = $this->user();
        $deposit = $this->deposit($partner->id, $partner->id);
        $data = [
            'user_id' => $partner->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => '1000.00',
            'effective_after' => '2026-12-01',
            'arbitrage_deposit_id' => $deposit,
        ];

        ArbitragePrincipalEntry::query()->create($data);

        $this->expectException(QueryException::class);
        ArbitragePrincipalEntry::query()->create($data);
    }

    public function test_a_share_credits_the_wallet_at_most_once(): void
    {
        $admin = $this->user();
        $partner = $this->user();
        $share = $this->share($this->pool($this->cycle(), $admin->id), $partner->id);
        $data = [
            'user_id' => $partner->id,
            'type' => StaffWalletEntry::TYPE_PARTNER_PROFIT,
            'amount' => '50.00',
            'arbitrage_pool_share_id' => $share,
            'reason' => 'Arbitrage cycle 1',
        ];

        StaffWalletEntry::query()->create($data);

        $this->expectException(QueryException::class);
        StaffWalletEntry::query()->create($data);
    }

    public function test_principal_entries_cannot_be_updated(): void
    {
        $partner = $this->user();
        $entry = ArbitragePrincipalEntry::query()->create([
            'user_id' => $partner->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => '500.00',
            'effective_after' => '2026-12-01',
        ]);

        $this->expectException(LogicException::class);
        $entry->update(['reason' => 'edited']);
    }

    public function test_principal_entries_cannot_be_deleted(): void
    {
        $partner = $this->user();
        $entry = ArbitragePrincipalEntry::query()->create([
            'user_id' => $partner->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => '500.00',
            'effective_after' => '2026-12-01',
        ]);

        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_principal_counts_only_when_effective_after_is_before_the_cycle_start(): void
    {
        $partner = $this->user();

        ArbitragePrincipalEntry::query()->create([
            'user_id' => $partner->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => '1000.00',
            'effective_after' => '2026-12-01',
        ]);
        ArbitragePrincipalEntry::query()->create([
            'user_id' => $partner->id,
            'type' => ArbitragePrincipalEntry::TYPE_REINVEST,
            'amount' => '200.00',
            'effective_after' => '2026-12-08',
        ]);

        // Same day as effective_after does not count (confirmed during that cycle).
        $this->assertSame('0.00', ArbitragePrincipalEntry::principalBefore($partner->id, '2026-12-01'));
        $this->assertSame('1000.00', ArbitragePrincipalEntry::principalBefore($partner->id, '2026-12-08'));
        $this->assertSame('1200.00', ArbitragePrincipalEntry::principalBefore($partner->id, '2026-12-09'));
    }

    public function test_company_balance_is_exact(): void
    {
        $this->assertSame('0.00', ArbitrageCompanyEntry::exactBalance());

        $admin = $this->user();
        $pool = $this->pool($this->cycle(), $admin->id);
        ArbitrageCompanyEntry::query()->create([
            'type' => ArbitrageCompanyEntry::TYPE_POOL_REMAINDER,
            'amount' => '0.07',
            'arbitrage_pool_id' => $pool,
        ]);

        $this->assertSame('0.07', ArbitrageCompanyEntry::exactBalance());
    }
}
