<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreCreditRepayment;
use App\Models\StoreExpense;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreCashMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_repayments_add_to_expected_cash_and_bank_and_the_day_ties(): void
    {
        [$store, $user, $offer] = $this->fixture();

        $record = $store->dailyCashRecords()->create([
            'business_date' => '2026-03-10',
            'opening_cash' => '1000.00',
            'opening_bank' => '0.00',
            // Opening 1000 + 300 repaid in cash - 100 expense = 1200. Bank: 0 + 200 repaid = 200.
            'closing_cash' => '1200.00',
            'closing_bank' => '200.00',
            'opened_by' => $user->id,
            'closed_by' => $user->id,
        ]);

        foreach ([['cash', '300.00'], ['bank', '200.00']] as [$method, $amount]) {
            StoreCreditRepayment::query()->create([
                'store_credit_offer_id' => $offer->id,
                'store_id' => $store->id,
                'store_daily_cash_record_id' => $record->id,
                'amount' => $amount,
                'method' => $method,
                'recorded_by' => $user->id,
                'paid_at' => '2026-03-10 12:00:00',
            ]);
        }

        StoreExpense::query()->create([
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $record->id,
            'amount' => '100.00',
            'category' => 'transportation',
            'payment_method' => 'cash',
            'description' => 'x',
            'recorded_by' => $user->id,
        ]);

        $row = (new StoreCashMetrics($store, '2026-03-01', '2026-03-31'))->reconciliation()[0];

        $this->assertSame('300.00', $row['credit_repayments_cash']);
        $this->assertSame('200.00', $row['credit_repayments_bank']);
        $this->assertSame('1200.00', $row['expected_cash']);
        $this->assertSame('200.00', $row['expected_bank']);
        $this->assertSame('1400.00', $row['expected_total']);
        $this->assertSame('1400.00', $row['counted_total']);
        $this->assertSame('0.00', $row['variance']);
    }

    public function test_a_day_without_repayments_is_unchanged(): void
    {
        [$store, $user] = $this->fixture();

        $store->dailyCashRecords()->create([
            'business_date' => '2026-03-10',
            'opening_cash' => '500.00',
            'opening_bank' => '0.00',
            'closing_cash' => '500.00',
            'closing_bank' => '0.00',
            'opened_by' => $user->id,
            'closed_by' => $user->id,
        ]);

        $row = (new StoreCashMetrics($store, '2026-03-01', '2026-03-31'))->reconciliation()[0];

        $this->assertSame('0.00', $row['credit_repayments_cash']);
        $this->assertSame('0.00', $row['credit_repayments_bank']);
        $this->assertSame('500.00', $row['expected_total']);
        $this->assertSame('0.00', $row['variance']);
    }

    public function test_repayments_recorded_on_another_stores_day_are_ignored(): void
    {
        [$store, $user] = $this->fixture();
        [$other, $otherUser, $otherOffer] = $this->fixture();

        $store->dailyCashRecords()->create([
            'business_date' => '2026-03-10',
            'opening_cash' => '500.00',
            'opening_bank' => '0.00',
            'closing_cash' => '500.00',
            'closing_bank' => '0.00',
            'opened_by' => $user->id,
            'closed_by' => $user->id,
        ]);

        $otherRecord = $other->dailyCashRecords()->create([
            'business_date' => '2026-03-10',
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'opened_by' => $otherUser->id,
        ]);

        StoreCreditRepayment::query()->create([
            'store_credit_offer_id' => $otherOffer->id,
            'store_id' => $other->id,
            'store_daily_cash_record_id' => $otherRecord->id,
            'amount' => '999.00',
            'method' => 'cash',
            'recorded_by' => $otherUser->id,
            'paid_at' => '2026-03-10 12:00:00',
        ]);

        $row = (new StoreCashMetrics($store, '2026-03-01', '2026-03-31'))->reconciliation()[0];

        $this->assertSame('0.00', $row['credit_repayments_cash']);
        $this->assertSame('500.00', $row['expected_total']);
    }

    /** @return array{0: Store, 1: User, 2: StoreCreditOffer} */
    private function fixture(): array
    {
        $store = Store::query()->create([
            'name' => 'Recon Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $user->id,
        ]);

        $offer = StoreCreditOffer::query()->create([
            'store_id' => $store->id,
            'created_by' => $user->id,
            'status' => StoreCreditOffer::STATUS_DISPATCHED,
            'amount' => '1000.00',
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => '1000.00',
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'phone_normalized' => '2348031234567',
        ]);

        return [$store, $user, $offer];
    }
}
