<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageProspect;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArbitrageProspectSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function make(array $over = []): ArbitrageProspect
    {
        return ArbitrageProspect::create(array_merge([
            'full_name' => 'Ada Obi',
            'email' => 'ada@example.com',
            'email_key' => 'ada@example.com',
            'whatsapp' => '08031234567',
            'whatsapp_key' => '2348031234567',
        ], $over));
    }

    public function test_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('arbitrage_prospects', [
            'full_name', 'email', 'email_key', 'whatsapp', 'whatsapp_key', 'status',
            'reviewed_by', 'reviewed_at', 'reject_reason', 'user_id', 'submitted_ip',
        ]));
    }

    public function test_status_defaults_to_new(): void
    {
        $this->assertSame(ArbitrageProspect::STATUS_NEW, $this->make()->fresh()->status);
    }

    public function test_duplicate_email_key_is_refused(): void
    {
        $this->make();
        $this->expectException(QueryException::class);
        $this->make(['whatsapp_key' => '2348039999999']);
    }

    public function test_duplicate_whatsapp_key_is_refused(): void
    {
        $this->make();
        $this->expectException(QueryException::class);
        $this->make(['email_key' => 'other@example.com']);
    }

    public function test_the_same_full_name_is_allowed(): void
    {
        $this->make();
        $second = $this->make(['email_key' => 'b@example.com', 'email' => 'b@example.com', 'whatsapp_key' => '2348037777777']);
        $this->assertSame('Ada Obi', $second->full_name);
        $this->assertSame(2, ArbitrageProspect::count());
    }
}
