<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\RecordStoreCreditRepayment;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use App\Support\Stores\StoreCashMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.credit_cap' => 100000, 'stores.credit_person_limit' => 100000]);
    }

    public function test_repayments_add_to_expected_cash_and_bank_in_their_own_buckets(): void
    {
        [$store, $member, $offer] = $this->world();

        $this->repay($member, $offer, '300.00', 'cash');
        $this->repay($member, $offer, '200.00', 'bank');

        $row = $this->row($store);

        $this->assertSame('300.00', $row['credit_repayments_cash']);
        $this->assertSame('200.00', $row['credit_repayments_bank']);
        $this->assertSame('1300.00', $row['expected_cash']);
        $this->assertSame('5200.00', $row['expected_bank']);
        $this->assertSame('6500.00', $row['expected_total']);
    }

    public function test_a_day_with_no_repayments_is_unchanged(): void
    {
        [$store] = $this->world();

        $row = $this->row($store);

        $this->assertSame('0.00', $row['credit_repayments_cash']);
        $this->assertSame('0.00', $row['credit_repayments_bank']);
        $this->assertSame('1000.00', $row['expected_cash']);
        $this->assertSame('5000.00', $row['expected_bank']);
        $this->assertSame('6000.00', $row['expected_total']);
    }

    public function test_a_counted_close_that_includes_the_repayment_reconciles_to_zero(): void
    {
        [$store, $member, $offer] = $this->world();

        $this->repay($member, $offer, '300.00', 'cash');

        $store->dailyCashRecords()->first()->forceFill([
            'closed_by' => $member->id,
            'closing_cash' => '1300.00',
            'closing_bank' => '5000.00',
        ])->save();

        $row = $this->row($store);

        $this->assertSame('closed', $row['status']);
        $this->assertSame('0.00', $row['variance']);
        $this->assertSame('0.00', $row['moved_cash_bank']);
    }

    public function test_a_counted_close_that_forgets_the_repayment_shows_the_shortfall(): void
    {
        [$store, $member, $offer] = $this->world();

        $this->repay($member, $offer, '300.00', 'cash');

        $store->dailyCashRecords()->first()->forceFill([
            'closed_by' => $member->id,
            'closing_cash' => '1000.00',
            'closing_bank' => '5000.00',
        ])->save();

        $this->assertSame('-300.00', $this->row($store)['variance']);
    }

    public function test_other_stores_repayments_are_not_counted(): void
    {
        [$store] = $this->world();
        [, $otherMember, $otherOffer] = $this->world();

        $this->repay($otherMember, $otherOffer, '400.00', 'cash');

        $this->assertSame('0.00', $this->row($store)['credit_repayments_cash']);
    }

    private function row(Store $store): array
    {
        $today = StoreBusinessDay::today();

        return (new StoreCashMetrics($store, $today, $today))->reconciliation()[0];
    }

    private function repay(User $member, StoreCreditOffer $offer, string $amount, string $method): void
    {
        app(RecordStoreCreditRepayment::class)->execute($member, $offer->fresh(), [
            'amount' => $amount,
            'method' => $method,
        ]);
    }

    /** @return array{0: Store, 1: User, 2: StoreCreditOffer} */
    private function world(): array
    {
        $store = Store::query()->create([
            'name' => 'Recon Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $member = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $member->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $member->id,
        ]);

        $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(),
            'opening_cash' => '1000.00',
            'opening_bank' => '5000.00',
            'opened_by' => $member->id,
        ]);

        $offer = StoreCreditOffer::query()->create([
            'store_id' => $store->id,
            'created_by' => $member->id,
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

        return [$store, $member, $offer];
    }
}
