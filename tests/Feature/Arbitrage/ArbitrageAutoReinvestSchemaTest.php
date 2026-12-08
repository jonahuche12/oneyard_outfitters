<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageAutoReinvestment;
use App\Models\ArbitrageCycle;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\ArbitragePoolShare;
use App\Models\ArbitrageReinvestSetting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArbitrageAutoReinvestSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['is_active' => true]);
    }

    private function share(User $partner): ArbitragePoolShare
    {
        $actor = $this->user();

        $cycle = ArbitrageCycle::query()->create([
            'cycle_number' => 1,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-06',
            'status' => 'finalized',
        ]);

        $pool = ArbitragePool::query()->create([
            'arbitrage_cycle_id' => $cycle->id,
            'total_net_profit' => '0.00',
            'rate' => '0.05',
            'pool_amount' => '0.00',
            'total_principal' => '0.00',
            'distributed_amount' => '0.00',
            'remainder_amount' => '0.00',
            'snapshot' => [],
            'finalized_by' => $actor->id,
            'finalized_at' => now(),
        ]);

        return ArbitragePoolShare::query()->create([
            'arbitrage_pool_id' => $pool->id,
            'user_id' => $partner->id,
            'principal' => '100000.00',
            'amount' => '5000.00',
        ]);
    }

    private function skipped(ArbitragePoolShare $share, User $partner): ArbitrageAutoReinvestment
    {
        return ArbitrageAutoReinvestment::query()->create([
            'arbitrage_pool_share_id' => $share->id,
            'user_id' => $partner->id,
            'percent' => 100,
            'share_amount' => '500.00',
            'amount' => '0.00',
            'status' => ArbitrageAutoReinvestment::STATUS_SKIPPED,
            'skip_reason' => ArbitrageAutoReinvestment::SKIP_BELOW_MINIMUM,
        ]);
    }

    public function test_the_new_columns_and_tables_exist(): void
    {
        $this->assertTrue(Schema::hasColumn('arbitrage_partners', 'auto_reinvest_percent'));
        $this->assertTrue(Schema::hasColumns('arbitrage_reinvest_settings', ['user_id', 'old_percent', 'new_percent', 'changed_by', 'terms_version', 'created_at']));
        $this->assertTrue(Schema::hasColumns('arbitrage_auto_reinvestments', [
            'arbitrage_pool_share_id', 'user_id', 'percent', 'share_amount', 'amount',
            'status', 'skip_reason', 'wallet_entry_id', 'principal_entry_id', 'created_at',
        ]));
    }

    public function test_automatic_reinvestment_is_off_by_default_everywhere(): void
    {
        $partner = $this->user();
        ArbitragePartner::query()->create(['user_id' => $partner->id, 'status' => ArbitragePartner::STATUS_ACTIVE]);

        $this->assertSame(0, ArbitragePartner::query()->where('user_id', $partner->id)->firstOrFail()->auto_reinvest_percent);
        $this->assertFalse((bool) config('arbitrage.auto_reinvest_enabled'));
        $this->assertSame([25, 50, 75, 100], ArbitragePartner::AUTO_REINVEST_PERCENTS);
    }

    public function test_one_automatic_reinvestment_per_pool_share(): void
    {
        $partner = $this->user();
        $share = $this->share($partner);

        $this->skipped($share, $partner);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->skipped($share, $partner);
    }

    public function test_setting_changes_are_append_only(): void
    {
        $partner = $this->user();

        $change = ArbitrageReinvestSetting::query()->create([
            'user_id' => $partner->id,
            'old_percent' => 0,
            'new_percent' => 50,
            'changed_by' => $partner->id,
            'terms_version' => 'v1',
        ]);

        $this->assertSame(50, $change->fresh()->new_percent);

        $this->expectException(\LogicException::class);
        $change->update(['new_percent' => 100]);
    }

    public function test_automatic_reinvestment_records_are_append_only(): void
    {
        $partner = $this->user();
        $record = $this->skipped($this->share($partner), $partner);

        try {
            $record->update(['amount' => '999.00']);
            $this->fail('An update should have been refused.');
        } catch (\LogicException) {
            $this->assertSame('0.00', $record->fresh()->amount);
        }

        $this->expectException(\LogicException::class);
        $record->delete();
    }
}
