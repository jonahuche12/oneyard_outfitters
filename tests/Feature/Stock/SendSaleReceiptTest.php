<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\SendSaleReceipt;
use App\Jobs\SendSaleReceiptEmail;
use App\Mail\SaleReceiptMail;
use App\Models\SaleReceiptEvent;
use App\Models\StockSale;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SendSaleReceiptTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private Store $store;

    private User $coordinator;

    private StockSale $sale;

    private User $sender;

    private function world(?string $customerEmail = 'buyer@example.com', bool $walkIn = false): void
    {
        [$this->store, $this->coordinator, $item] = $this->rewardStore();

        $customer = $walkIn ? null : $this->rewardCustomer($this->store, $customerEmail === null ? [] : ['email' => $customerEmail]);
        $this->sale = $this->rewardSale($this->coordinator, $this->store, $item, $customer, '5000', '3');
        $this->sender = User::factory()->create(['is_active' => true]);
    }

    private function send(?User $actor = null, ?string $email = null): array
    {
        return app(SendSaleReceipt::class)->execute($actor ?? $this->sender, $this->store, $this->sale, $email);
    }

    public function test_it_queues_a_customer_email_and_a_coordinator_copy_when_someone_else_sends(): void
    {
        Queue::fake();
        $this->world();

        $result = $this->send();

        Queue::assertPushed(SendSaleReceiptEmail::class, 2);
        Queue::assertPushed(SendSaleReceiptEmail::class, fn ($j) => $j->recipientType === 'customer' && $j->email === 'buyer@example.com');
        Queue::assertPushed(SendSaleReceiptEmail::class, fn ($j) => $j->recipientType === 'coordinator' && $j->email === $this->coordinator->email);
        $this->assertSame('b***@example.com', $result['customer']);
        $this->assertNotNull($result['coordinator']);
        $this->assertSame(2, SaleReceiptEvent::query()->where('event_type', 'queued')->count());
    }

    public function test_the_coordinator_gets_no_copy_of_a_receipt_they_send_themselves(): void
    {
        Queue::fake();
        $this->world();

        $result = $this->send($this->coordinator);

        Queue::assertPushed(SendSaleReceiptEmail::class, 1);
        $this->assertNull($result['coordinator']);
    }

    public function test_a_walk_in_needs_a_typed_address_and_it_is_used(): void
    {
        Queue::fake();
        $this->world(null, true);

        try {
            $this->send();
            $this->fail('A walk-in without an address should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }
        Queue::assertNothingPushed();
        $this->assertSame(0, SaleReceiptEvent::query()->count());

        $this->send(null, 'walkin@example.com');
        Queue::assertPushed(SendSaleReceiptEmail::class, fn ($j) => $j->recipientType === 'customer' && $j->email === 'walkin@example.com');
    }

    public function test_a_typed_address_wins_over_the_customer_email(): void
    {
        Queue::fake();
        $this->world();

        $this->send(null, 'other@example.com');

        Queue::assertPushed(SendSaleReceiptEmail::class, fn ($j) => $j->recipientType === 'customer' && $j->email === 'other@example.com');
    }

    public function test_an_invalid_address_is_refused(): void
    {
        Queue::fake();
        $this->world();

        $this->expectException(ValidationException::class);
        $this->send(null, 'not-an-email');
    }

    public function test_the_caps_limit_customer_sends_and_coordinator_copies(): void
    {
        Queue::fake();
        $this->world();

        for ($i = 0; $i < SendSaleReceipt::MAX_CUSTOMER_SENDS; $i++) {
            $this->send();
        }

        $this->assertSame(5, SaleReceiptEvent::query()->where('event_type', 'queued')->where('recipient_type', 'customer')->count());
        $this->assertSame(3, SaleReceiptEvent::query()->where('event_type', 'queued')->where('recipient_type', 'coordinator')->count());

        $this->expectException(ValidationException::class);
        $this->send();
    }

    public function test_a_sale_of_another_store_is_refused(): void
    {
        Queue::fake();
        $this->world();
        [$otherStore, $otherCoordinator, $otherItem] = $this->rewardStore();
        $otherSale = $this->rewardSale($otherCoordinator, $otherStore, $otherItem, $this->rewardCustomer($otherStore, ['email' => 'x@example.com']), '12000');

        $this->expectException(InvalidArgumentException::class);
        app(SendSaleReceipt::class)->execute($this->sender, $this->store, $otherSale, null);
    }

    public function test_the_job_emails_a_pdf_receipt_and_records_a_masked_event_even_when_rewards_are_off(): void
    {
        config(['rewards.enabled' => false]);
        Mail::fake();
        $this->world();

        (new SendSaleReceiptEmail($this->sale->id, 'customer', 'buyer@example.com', $this->sender->id))->handle();

        Mail::assertSent(SaleReceiptMail::class, fn (SaleReceiptMail $m) => $m->hasTo('buyer@example.com')
            && str_starts_with($m->pdfBytes, '%PDF')
            && $m->recipientType === 'customer');

        $event = SaleReceiptEvent::query()->where('event_type', 'sent')->firstOrFail();
        $this->assertSame('b***@example.com', $event->recipient_masked);
        $this->assertStringNotContainsString('buyer@example.com', json_encode($event->toArray()));
    }

    public function test_the_coordinator_copy_is_marked_as_a_copy(): void
    {
        Mail::fake();
        $this->world();

        (new SendSaleReceiptEmail($this->sale->id, 'coordinator', $this->coordinator->email, $this->sender->id))->handle();

        Mail::assertSent(SaleReceiptMail::class, fn (SaleReceiptMail $m) => $m->recipientType === 'coordinator'
            && str_contains($m->envelope()->subject, 'Receipt copy'));
    }

    public function test_a_failed_job_records_a_failed_event(): void
    {
        $this->world();

        (new SendSaleReceiptEmail($this->sale->id, 'customer', 'buyer@example.com', $this->sender->id))
            ->failed(new RuntimeException('smtp down'));

        $this->assertSame(1, SaleReceiptEvent::query()->where('event_type', 'failed')->where('recipient_masked', 'b***@example.com')->count());
    }

    public function test_receipt_events_are_append_only(): void
    {
        $this->world();
        $event = SaleReceiptEvent::query()->create([
            'stock_sale_id' => $this->sale->id,
            'event_type' => 'queued',
            'recipient_type' => 'customer',
            'recipient_masked' => 'b***@example.com',
        ]);

        try {
            $event->update(['event_type' => 'changed']);
            $this->fail('Updating should be refused.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        $this->expectException(LogicException::class);
        $event->delete();
    }
}
