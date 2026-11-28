<?php

namespace Tests\Feature\Stores;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StoreCreditSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_tables_exist_with_required_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('store_credit_offers', [
            'store_id', 'created_by', 'status', 'amount', 'commission_percent', 'commission_amount',
            'repayable_amount', 'due_date', 'person_name', 'person_phone', 'phone_normalized',
            'person_email', 'person_address', 'bank_code', 'account_name', 'account_number',
            'account_last_four', 'token_hash', 'token_expires_at', 'last_sent_at',
            'consent_terms_version', 'consented_at', 'consent_ip', 'submitted_at',
            'approved_by', 'approved_at', 'dispatched_by', 'dispatched_at',
            'dispatch_receipt_path', 'dispatch_reference', 'dispatch_account_snapshot',
            'settled_at', 'rejection_reason', 'cancellation_reason',
        ]));

        $this->assertTrue(Schema::hasColumns('store_credit_events', [
            'store_credit_offer_id', 'actor_id', 'event_type', 'details', 'created_at',
        ]));

        $this->assertTrue(Schema::hasColumns('store_credit_repayments', [
            'store_credit_offer_id', 'store_id', 'store_daily_cash_record_id', 'amount',
            'method', 'reference', 'note', 'recorded_by', 'paid_at', 'created_at',
        ]));
    }

    public function test_token_hash_is_unique(): void
    {
        $unique = collect(Schema::getIndexes('store_credit_offers'))
            ->contains(fn ($i) => $i['unique'] && $i['columns'] === ['token_hash']);

        $this->assertTrue($unique);
    }

    public function test_cap_and_person_lookup_indexes_exist(): void
    {
        $names = collect(Schema::getIndexes('store_credit_offers'))->pluck('name');

        $this->assertTrue($names->contains('store_credit_offers_store_status_index'));
        $this->assertTrue($names->contains('store_credit_offers_store_phone_index'));
        $this->assertTrue($names->contains('store_credit_offers_phone_status_index'));
    }

    public function test_event_actor_is_nullable_and_repayment_day_is_required(): void
    {
        $actor = collect(Schema::getColumns('store_credit_events'))->firstWhere('name', 'actor_id');
        $day = collect(Schema::getColumns('store_credit_repayments'))->firstWhere('name', 'store_daily_cash_record_id');

        $this->assertTrue($actor['nullable']);
        $this->assertFalse($day['nullable']);
    }

    public function test_repayments_and_events_have_no_updated_at(): void
    {
        $this->assertFalse(Schema::hasColumn('store_credit_events', 'updated_at'));
        $this->assertFalse(Schema::hasColumn('store_credit_repayments', 'updated_at'));
    }
}
