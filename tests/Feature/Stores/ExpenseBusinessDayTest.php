<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\RecordStoreExpense;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ExpenseBusinessDayTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_expense_uses_the_lagos_day_not_the_utc_day(): void
    {
        // 23:45 UTC on 25 Nov is already 26 Nov in Lagos.
        Carbon::setTestNow(Carbon::parse('2026-11-25 23:45:00', 'UTC'));

        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now(),
            'assigned_by' => $user->id,
        ]);

        $data = [
            'amount' => '500.00',
            'category' => 'transportation',
            'payment_method' => 'cash',
            'description' => 'Boundary test',
        ];

        $store->dailyCashRecords()->create([
            'business_date' => '2026-11-25',
            'opening_cash' => '1000.00',
            'opening_bank' => '0.00',
            'opened_by' => $user->id,
        ]);

        try {
            app(RecordStoreExpense::class)->execute($user, $store, $data);
            $this->fail('The 25 Nov record must not count once it is 26 Nov in Lagos.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('business_day', $e->errors());
        }

        $store->dailyCashRecords()->create([
            'business_date' => '2026-11-26',
            'opening_cash' => '1000.00',
            'opening_bank' => '0.00',
            'opened_by' => $user->id,
        ]);

        $result = app(RecordStoreExpense::class)->execute($user, $store, $data);
        $this->assertSame('500.00', $result['expense']->amount);
    }
}
