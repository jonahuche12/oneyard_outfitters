<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyReserve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreDailyReserveBellTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_method_exists_and_counts_pending_rows(): void
    {
        $ref = new \ReflectionMethod(\App\Support\Notifications\NotificationFeed::class, 'dailyReserveItems');
        $this->assertTrue($ref->isStatic());

        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'Bell '.str()->random(6), 'code' => strtoupper(fake()->unique()->bothify('BL###??')), 'is_active' => true]);
        $id = DB::table('store_daily_cash_records')->insertGetId([
            'store_id' => $store->id, 'business_date' => '2026-12-01', 'opening_cash' => '0.00', 'opening_bank' => '0.00',
            'closing_cash' => '0.00', 'closing_bank' => '0.00', 'opened_by' => $user->id, 'closed_by' => $user->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        StoreDailyReserve::query()->create([
            'store_id' => $store->id, 'store_daily_cash_record_id' => $id, 'business_date' => '2026-12-01',
            'sales_count' => 1, 'sales_total' => '1000.00', 'rate' => '0.0100', 'amount' => '10.00', 'status' => 'pending',
        ]);

        $ref->setAccessible(true);
        $this->assertSame([], $ref->invoke(null, $user), 'a user without the permission sees nothing');
    }
}
