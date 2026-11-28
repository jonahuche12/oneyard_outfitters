<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\StoreCreditRepayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class StoreCreditModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_number_is_encrypted_at_rest_and_hidden_with_the_token_hash(): void
    {
        $offer = $this->offer([
            'account_number' => '0123456789',
            'token_hash' => hash('sha256', 'raw-token'),
        ]);

        $raw = DB::table('store_credit_offers')->where('id', $offer->id)->value('account_number');

        $this->assertNotSame('0123456789', $raw);
        $this->assertSame('0123456789', $offer->fresh()->account_number);

        $array = $offer->fresh()->toArray();

        $this->assertArrayNotHasKey('account_number', $array);
        $this->assertArrayNotHasKey('token_hash', $array);
    }

    public function test_outstanding_amount_falls_with_repayments_and_never_goes_below_zero(): void
    {
        $offer = $this->offer(['repayable_amount' => '1100.00']);

        $this->assertSame('1100.00', $offer->outstandingAmount());

        $this->repay($offer, '400.00');
        $this->assertSame('400.00', $offer->fresh()->repaidAmount());
        $this->assertSame('700.00', $offer->fresh()->outstandingAmount());

        $this->repay($offer, '700.00');
        $this->assertSame('0.00', $offer->fresh()->outstandingAmount());

        $this->repay($offer, '50.00');
        $this->assertSame('0.00', $offer->fresh()->outstandingAmount());
    }

    public function test_events_allow_a_null_actor_and_are_append_only(): void
    {
        $offer = $this->offer();

        $event = StoreCreditEvent::query()->create([
            'store_credit_offer_id' => $offer->id,
            'actor_id' => null,
            'event_type' => 'consented',
            'details' => ['ip' => '203.0.113.9'],
        ]);

        $this->assertNull($event->fresh()->actor_id);
        $this->assertSame(['ip' => '203.0.113.9'], $event->fresh()->details);

        try {
            $event->update(['event_type' => 'changed']);
            $this->fail('Event update should be refused.');
        } catch (LogicException) {
            $this->assertSame('consented', $event->fresh()->event_type);
        }

        $this->expectException(LogicException::class);
        $event->delete();
    }

    public function test_repayments_are_append_only(): void
    {
        $offer = $this->offer();
        $repayment = $this->repay($offer, '100.00');

        try {
            $repayment->update(['amount' => '1.00']);
            $this->fail('Repayment update should be refused.');
        } catch (LogicException) {
            $this->assertSame('100.00', (string) $repayment->fresh()->amount);
        }

        $this->expectException(LogicException::class);
        $repayment->delete();
    }

    public function test_offer_relationships_resolve(): void
    {
        $offer = $this->offer();
        $this->repay($offer, '100.00');
        StoreCreditEvent::query()->create([
            'store_credit_offer_id' => $offer->id,
            'event_type' => 'created',
        ]);

        $this->assertSame($offer->store_id, $offer->store->id);
        $this->assertSame($offer->created_by, $offer->creator->id);
        $this->assertCount(1, $offer->repayments);
        $this->assertCount(1, $offer->events);
    }

    private function offer(array $attributes = []): StoreCreditOffer
    {
        $store = Store::query()->create([
            'name' => 'Credit Model Store '.str()->random(8),
            'code' => strtoupper(fake()->unique()->bothify('CM###??')),
            'is_active' => true,
        ]);
        $creator = User::factory()->create(['is_active' => true]);

        return StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => $creator->id,
            'status' => StoreCreditOffer::STATUS_DISPATCHED,
            'amount' => '1000.00',
            'commission_percent' => '10.00',
            'commission_amount' => '100.00',
            'repayable_amount' => '1100.00',
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Model Person',
            'person_phone' => '08031111111',
            'phone_normalized' => '2348031111111',
        ], $attributes));
    }

    private function repay(StoreCreditOffer $offer, string $amount): StoreCreditRepayment
    {
        $store = $offer->store;
        $user = User::factory()->create(['is_active' => true]);

        $day = $store->dailyCashRecords()->first()
            ?? $store->dailyCashRecords()->create([
                'business_date' => today()->toDateString(),
                'opening_cash' => '1000.00',
                'opening_bank' => '5000.00',
                'opened_by' => $user->id,
            ]);

        return StoreCreditRepayment::query()->create([
            'store_credit_offer_id' => $offer->id,
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $day->id,
            'amount' => $amount,
            'method' => 'cash',
            'recorded_by' => $user->id,
            'paid_at' => now(),
        ]);
    }
}
