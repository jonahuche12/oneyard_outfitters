<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageProspect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicArbitrageInterestHttpTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'full_name' => 'Ada Obi',
            'email' => 'ada@example.com',
            'whatsapp' => '08031234567',
        ], $over);
    }

    public function test_a_guest_can_submit_interest(): void
    {
        $this->postJson(route('arbitrage.interest.store'), $this->payload())
            ->assertCreated()
            ->assertJsonPath('message', 'Thank you. Your interest has been received.');

        $this->assertSame(1, ArbitrageProspect::count());
        $this->assertSame('new', ArbitrageProspect::first()->status);
    }

    public function test_a_filled_honeypot_stores_nothing_but_looks_successful(): void
    {
        $this->postJson(route('arbitrage.interest.store'), $this->payload(['website' => 'http://spam.test']))
            ->assertCreated();

        $this->assertSame(0, ArbitrageProspect::count());
    }

    public function test_duplicates_return_a_generic_validation_error(): void
    {
        $this->postJson(route('arbitrage.interest.store'), $this->payload())->assertCreated();

        $this->postJson(route('arbitrage.interest.store'), $this->payload(['whatsapp' => '08037770000']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertSame(1, ArbitrageProspect::count());
    }

    public function test_invalid_input_returns_validation_errors(): void
    {
        $this->postJson(route('arbitrage.interest.store'), $this->payload(['email' => 'nope', 'whatsapp' => '12']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'whatsapp']);
    }

    public function test_the_endpoint_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('arbitrage.interest.store'), $this->payload([
                'email' => "p{$i}@example.com",
                'whatsapp' => sprintf('0803123456%d', $i),
            ]))->assertCreated();
        }

        $this->postJson(route('arbitrage.interest.store'), $this->payload([
            'email' => 'p9@example.com',
            'whatsapp' => '08031234569',
        ]))->assertStatus(429);
    }
}
