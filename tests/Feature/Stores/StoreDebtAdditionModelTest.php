<?php

namespace Tests\Feature\Stores;

use App\Models\StoreDebt;
use App\Models\StoreDebtAddition;
use App\Models\StoreDebtPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class StoreDebtAdditionModelTest extends TestCase
{
    use RefreshDatabase;

    private function debt(string $amount = '10000.00'): array
    {
        $user = User::factory()->create();
        $storeId = DB::table('stores')->insertGetId([
            'name' => 'S', 'code' => 'S1', 'type' => 'store', 'is_active' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $debt = StoreDebt::query()->create([
            'store_id' => $storeId, 'created_by' => $user->id, 'status' => 'open',
            'creditor_name' => 'Ade', 'creditor_phone' => '08000000000', 'amount' => $amount,
        ]);

        return [$debt, $user, $storeId];
    }

    public function test_additions_raise_the_total_and_payments_lower_the_balance(): void
    {
        [$debt, $user, $storeId] = $this->debt();

        StoreDebtAddition::query()->create(['store_debt_id' => $debt->id, 'store_id' => $storeId, 'amount' => '2500.50', 'reason' => 'More goods', 'recorded_by' => $user->id]);
        StoreDebtPayment::query()->create(['store_debt_id' => $debt->id, 'store_id' => $storeId, 'amount' => '3000.00', 'recorded_by' => $user->id, 'paid_at' => now()]);

        $fresh = $debt->fresh();
        $this->assertSame('10000.00', (string) $fresh->amount);
        $this->assertSame('12500.50', $fresh->totalOwed());
        $this->assertSame('9500.50', $fresh->outstandingAmount());
    }

    public function test_a_debt_with_no_additions_is_unchanged(): void
    {
        [$debt] = $this->debt('800.00');

        $this->assertSame('800.00', $debt->totalOwed());
        $this->assertSame('800.00', $debt->outstandingAmount());
    }

    public function test_additions_are_append_only(): void
    {
        [$debt, $user, $storeId] = $this->debt();
        $a = StoreDebtAddition::query()->create(['store_debt_id' => $debt->id, 'store_id' => $storeId, 'amount' => '100.00', 'reason' => 'More goods', 'recorded_by' => $user->id]);

        $this->expectException(LogicException::class);
        $a->update(['amount' => '1.00']);
    }
}
