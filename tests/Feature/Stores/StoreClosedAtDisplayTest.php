<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreClosedAtDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_closed_card_shows_the_close_time_in_lagos_time(): void
    {
        Carbon::setTestNow('2026-12-06 15:00:00');
        config(['stores.timezone' => 'Africa/Lagos']);

        $store = Store::query()->create(['name' => 'Time Store', 'code' => 'TMS01', 'is_active' => true]);
        $coordinator = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $coordinator->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => '2026-12-01 00:00:00',
        ]);

        $record = StoreDailyCashRecord::query()->create([
            'store_id' => $store->id,
            'business_date' => '2026-12-06',
            'opening_cash' => '1000.00',
            'opening_bank' => '500.00',
            'opened_by' => $coordinator->id,
            'closing_cash' => '900.00',
            'closing_bank' => '700.00',
            'closed_by' => $coordinator->id,
            'closed_at' => '2026-12-06 11:30:00',
        ]);

        // A later save must not change the displayed close time.
        $record->forceFill(['close_note' => null])->save();
        $record->touch();

        $this->actingAs($coordinator)
            ->get(route('stores.show', $store))
            ->assertOk()
            ->assertSee('06 Dec, 12:30 PM');
    }
}
