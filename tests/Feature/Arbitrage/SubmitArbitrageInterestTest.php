<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\SubmitArbitrageInterest;
use App\Models\ArbitrageProspect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubmitArbitrageInterestTest extends TestCase
{
    use RefreshDatabase;

    private function submit(array $over = [], ?string $ip = '10.0.0.1'): ArbitrageProspect
    {
        return app(SubmitArbitrageInterest::class)->execute(array_merge([
            'full_name' => 'Ada Obi',
            'email' => 'ada@example.com',
            'whatsapp' => '08031234567',
        ], $over), $ip);
    }

    private function refused(array $over, string $field): void
    {
        try {
            $this->submit($over);
            $this->fail('Expected a validation error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    private function user(array $over = []): User
    {
        return User::create(array_merge([
            'name' => 'Existing Person',
            'email' => 'existing@example.com',
            'phone' => '+2348039990000',
            'password' => Str::random(40),
            'is_active' => true,
        ], $over));
    }

    public function test_a_valid_submission_is_stored_as_new_with_normalized_keys(): void
    {
        $p = $this->submit(['full_name' => "  Ada   Obi ", 'email' => 'ADA@Example.com']);

        $this->assertSame('new', $p->status);
        $this->assertSame('Ada Obi', $p->full_name);
        $this->assertSame('ada@example.com', $p->email_key);
        $this->assertSame('2348031234567', $p->whatsapp_key);
        $this->assertSame('10.0.0.1', $p->submitted_ip);
    }

    public function test_the_same_full_name_is_allowed(): void
    {
        $this->submit();
        $this->submit(['email' => 'b@example.com', 'whatsapp' => '08037770000']);
        $this->assertSame(2, ArbitrageProspect::count());
    }

    public function test_duplicate_email_in_any_case_is_refused(): void
    {
        $this->submit();
        $this->refused(['email' => 'ADA@example.com', 'whatsapp' => '08037770000'], 'email');
        $this->assertSame(1, ArbitrageProspect::count());
    }

    public function test_duplicate_whatsapp_in_a_different_format_is_refused(): void
    {
        $this->submit();
        $this->refused(['email' => 'b@example.com', 'whatsapp' => '+234 803 123 4567'], 'email');
        $this->refused(['email' => 'c@example.com', 'whatsapp' => '2348031234567'], 'email');
        $this->assertSame(1, ArbitrageProspect::count());
    }

    public function test_an_existing_user_email_or_phone_blocks_the_submission(): void
    {
        $this->user();
        $this->refused(['email' => 'existing@example.com', 'whatsapp' => '08037770000'], 'email');
        $this->refused(['email' => 'new@example.com', 'whatsapp' => '08039990000'], 'email');
        $this->assertSame(0, ArbitrageProspect::count());
    }

    public function test_a_rejected_prospect_keeps_blocking_its_details(): void
    {
        $p = $this->submit();
        $p->update(['status' => ArbitrageProspect::STATUS_REJECTED, 'reject_reason' => 'Not suitable at this time.']);

        $this->refused(['whatsapp' => '08037770000'], 'email');
        $this->refused(['email' => 'other@example.com'], 'email');
    }

    public function test_the_duplicate_message_is_generic(): void
    {
        $this->user();
        try {
            $this->submit(['email' => 'existing@example.com']);
        } catch (ValidationException $e) {
            $this->assertSame([SubmitArbitrageInterest::DUPLICATE_MESSAGE], $e->errors()['email']);
            return;
        }
        $this->fail('Expected a validation error.');
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->refused(['full_name' => ''], 'full_name');
        $this->refused(['full_name' => 'Al'], 'full_name');
        $this->refused(['email' => 'not-an-email'], 'email');
        $this->refused(['whatsapp' => ''], 'whatsapp');
        $this->refused(['whatsapp' => 'abc'], 'whatsapp');
        $this->refused(['whatsapp' => '0803'], 'whatsapp');
        $this->assertSame(0, ArbitrageProspect::count());
    }
}
