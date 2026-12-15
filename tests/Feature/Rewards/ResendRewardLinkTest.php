<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\ClaimSaleReward;
use App\Actions\Rewards\DeliverReward;
use App\Actions\Rewards\EvaluateSaleReward;
use App\Actions\Rewards\ResendRewardLink;
use App\Jobs\SendSaleRewardEmail;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Mail\SaleRewardLink;
use App\Models\Customer;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Rewards\Vendor\AirtimeVendor;
use App\Support\Rewards\Vendor\FakeAirtimeVendor;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class ResendRewardLinkTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private ?User $manager = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
        config(['services.whatsapp.enabled' => false]);
    }

    private function bind(array $purchase = [], array $query = []): FakeAirtimeVendor
    {
        $fake = new FakeAirtimeVendor($purchase, $query);
        app()->instance(AirtimeVendor::class, $fake);

        return $fake;
    }

    private function manager(): User
    {
        if ($this->manager) {
            return $this->manager;
        }

        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'rewards.manage'],
            ['name' => 'Manage Rewards', 'description' => 'Test']
        );
        $role = Role::query()->create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'description' => 'Test']);
        $role->permissions()->attach($permission->id);
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role->id);

        return $this->manager = $user->fresh();
    }

    /** @return array{0: CustomerReward, 1: string} */
    private function pendingReward(): array
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token;
        Customer::query()->whereKey($reward->customer_id)->update(['email' => 'buyer@example.com']);

        return [$reward->fresh(), $token];
    }

    private function failedReward(): CustomerReward
    {
        [$reward, $token] = $this->pendingReward();
        app(ClaimSaleReward::class)->execute($token, 'mtn', 'airtime');
        $this->bind([VendorResult::failed('Insufficient float')]);
        app(DeliverReward::class)->execute($reward->id);

        return $reward->fresh();
    }

    /** @param  array<int, string>  $channels */
    private function resend(CustomerReward $reward, array $channels = ['email'], string $reason = 'Customer lost the message'): CustomerReward
    {
        return app(ResendRewardLink::class)->execute($this->manager(), $reward->id, $reason, $channels);
    }

    private function newToken(): string
    {
        return Queue::pushed(SendSaleRewardEmail::class)->last()->token;
    }

    private function assertRefused(callable $call, string $key = 'reward'): void
    {
        try {
            $call();
            $this->fail('Expected the resend to be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    public function test_a_pending_reward_gets_a_new_link_and_the_old_one_dies(): void
    {
        [$reward, $old] = $this->pendingReward();
        $oldHash = $reward->claim_token_hash;

        $this->resend($reward);

        $reward->refresh();
        $new = $this->newToken();

        $this->assertNotSame($old, $new);
        $this->assertNotSame($oldHash, $reward->claim_token_hash);
        $this->assertSame(hash('sha256', $new), $reward->claim_token_hash);
        $this->assertTrue($reward->claim_expires_at->isFuture());
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);

        $this->assertNull(app(ClaimSaleReward::class)->execute($old, 'mtn', 'airtime'));
        $this->assertNotNull(app(ClaimSaleReward::class)->execute($new, 'mtn', 'airtime'));
    }

    public function test_the_event_records_who_and_why_but_never_the_token(): void
    {
        [$reward] = $this->pendingReward();

        $this->resend($reward, ['email'], 'Customer asked for the link again');

        $event = CustomerRewardEvent::query()->where('event_type', 'link_resent')->firstOrFail();
        $json = json_encode($event->details);

        $this->assertSame($this->manager()->id, (int) $event->actor_id);
        $this->assertSame('Customer asked for the link again', $event->details['reason']);
        $this->assertStringNotContainsString($this->newToken(), $json);
        $this->assertStringNotContainsString($reward->fresh()->claim_token_hash, $json);
    }

    public function test_whatsapp_gets_the_new_token_when_chosen(): void
    {
        config(['services.whatsapp.enabled' => true]);
        [$reward, $old] = $this->pendingReward();

        $this->resend($reward, ['whatsapp']);

        Queue::assertPushed(SendSaleRewardWhatsApp::class, fn ($job) => $job->token !== $old);
        Queue::assertPushed(SendSaleRewardEmail::class, 1);
    }

    public function test_a_sent_reward_returns_to_pending(): void
    {
        [$reward] = $this->pendingReward();
        $reward->forceFill(['status' => CustomerReward::STATUS_SENT, 'sent_at' => now()])->save();

        $this->resend($reward);

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);
        $this->assertNull($reward->sent_at);
    }

    public function test_an_expired_reward_gets_a_fresh_window(): void
    {
        [$reward] = $this->pendingReward();
        $reward->forceFill([
            'status' => CustomerReward::STATUS_EXPIRED,
            'claim_expires_at' => now()->subDay(),
        ])->save();

        $this->resend($reward);

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);
        $this->assertTrue($reward->claim_expires_at->isFuture());
    }

    public function test_a_failed_reward_is_reset_after_the_vendor_says_it_was_not_bought(): void
    {
        $reward = $this->failedReward();
        $this->assertSame(CustomerReward::STATUS_FAILED, $reward->status);
        $oldReference = $reward->vendor_reference;
        $this->bind([], [VendorResult::failed('No record')]);

        $this->resend($reward);

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);
        $this->assertNull($reward->network);
        $this->assertNull($reward->claimed_at);
        $this->assertNull($reward->vendor_reference);
        $this->assertNull($reward->failure_reason);

        $event = CustomerRewardEvent::query()->where('event_type', 'link_resent')->firstOrFail();
        $this->assertSame($oldReference, $event->details['old_reference']);
        $this->assertSame('failed', $event->details['old_status']);

        $this->assertNotNull(app(ClaimSaleReward::class)->execute($this->newToken(), 'glo', 'airtime'));
    }

    public function test_a_failed_reward_the_vendor_says_was_delivered_is_settled_and_nothing_is_sent(): void
    {
        $reward = $this->failedReward();
        $this->bind([], [VendorResult::delivered([])]);

        $result = $this->resend($reward);

        $this->assertSame(CustomerReward::STATUS_DELIVERED, $result->fresh()->status);
        $this->assertSame(0, CustomerRewardEvent::query()->where('event_type', 'link_resent')->count());
        Queue::assertPushed(SendSaleRewardEmail::class, 1);
    }

    public function test_an_unclear_vendor_answer_refuses_and_changes_nothing(): void
    {
        $reward = $this->failedReward();
        $this->bind([], [VendorResult::unknown('No answer')]);

        $this->assertRefused(fn () => $this->resend($reward));

        $this->assertSame(CustomerReward::STATUS_FAILED, $reward->fresh()->status);
        $this->assertSame(0, CustomerRewardEvent::query()->where('event_type', 'link_resent')->count());
    }

    public function test_unknown_claimed_delivered_and_cancelled_rewards_are_refused(): void
    {
        [$reward] = $this->pendingReward();

        foreach ([
            CustomerReward::STATUS_UNKNOWN,
            CustomerReward::STATUS_CLAIMED,
            CustomerReward::STATUS_DELIVERING,
            CustomerReward::STATUS_DELIVERED,
            CustomerReward::STATUS_CANCELLED,
        ] as $status) {
            $reward->forceFill(['status' => $status])->save();
            $this->assertRefused(fn () => $this->resend($reward));
            $this->assertSame($status, $reward->fresh()->status);
        }

        $this->assertSame(0, CustomerRewardEvent::query()->where('event_type', 'link_resent')->count());
    }

    public function test_a_reward_can_be_resent_three_times_and_not_a_fourth(): void
    {
        [$reward] = $this->pendingReward();

        for ($i = 1; $i <= 3; $i++) {
            $this->resend($reward, ['email'], 'Resend number '.$i.' for this customer');
        }

        $this->assertRefused(fn () => $this->resend($reward, ['email'], 'Resend number four for this customer'));
        $this->assertSame(3, CustomerRewardEvent::query()->where('event_type', 'link_resent')->count());
    }

    public function test_it_needs_the_manage_permission(): void
    {
        [$reward] = $this->pendingReward();
        $nobody = User::factory()->create(['is_active' => true]);

        $this->expectException(AuthorizationException::class);

        app(ResendRewardLink::class)->execute($nobody, $reward->id, 'Customer lost the message', ['email']);
    }

    public function test_a_short_reason_or_no_channel_is_refused(): void
    {
        [$reward] = $this->pendingReward();

        $this->assertRefused(fn () => $this->resend($reward, ['email'], 'short'), 'reason');
        $this->assertRefused(fn () => $this->resend($reward, []), 'channels');
        $this->assertSame(0, CustomerRewardEvent::query()->where('event_type', 'link_resent')->count());
    }

    public function test_email_is_refused_when_the_customer_has_no_email(): void
    {
        [$reward] = $this->pendingReward();
        Customer::query()->whereKey($reward->customer_id)->update(['email' => null]);

        $this->assertRefused(fn () => $this->resend($reward, ['email']), 'channels');
    }

    public function test_whatsapp_is_refused_while_the_flag_is_off(): void
    {
        [$reward] = $this->pendingReward();

        $this->assertRefused(fn () => $this->resend($reward, ['whatsapp']), 'channels');
    }

    public function test_the_sales_recorder_may_resend_because_the_destination_is_fixed(): void
    {
        [$reward] = $this->pendingReward();
        $reward->forceFill(['recorded_by' => $this->manager()->id])->save();

        $this->resend($reward);

        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'link_resent')->count());
    }

    public function test_the_email_job_sends_again_after_a_resend_but_only_once_per_resend(): void
    {
        Mail::fake();
        [$reward, $old] = $this->pendingReward();

        (new SendSaleRewardEmail($reward->id, $old))->handle();
        Mail::assertSent(SaleRewardLink::class, 1);

        (new SendSaleRewardEmail($reward->id, $old))->handle();
        Mail::assertSent(SaleRewardLink::class, 1);

        $this->resend($reward);
        $new = $this->newToken();

        (new SendSaleRewardEmail($reward->id, $new))->handle();
        Mail::assertSent(SaleRewardLink::class, 2);

        (new SendSaleRewardEmail($reward->id, $new))->handle();
        Mail::assertSent(SaleRewardLink::class, 2);
    }

    public function test_the_detail_page_offers_the_button_and_the_post_resends(): void
    {
        [$reward] = $this->pendingReward();

        $this->actingAs($this->manager())
            ->get(route('rewards.manage.show', $reward))
            ->assertOk()
            ->assertSee('Resend claim link');

        $this->actingAs($this->manager())
            ->post(route('rewards.manage.resend', $reward), [
                'resend_reason' => 'Customer lost the message',
                'channels' => ['email'],
            ])
            ->assertRedirect(route('rewards.manage.show', $reward))
            ->assertSessionHas('status');

        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'link_resent')->count());
    }

    public function test_a_user_without_permission_is_forbidden_and_an_unknown_reward_shows_why(): void
    {
        [$reward] = $this->pendingReward();

        $this->actingAs(User::factory()->create(['is_active' => true]))
            ->post(route('rewards.manage.resend', $reward), [
                'resend_reason' => 'Customer lost the message',
                'channels' => ['email'],
            ])
            ->assertForbidden();

        $reward->forceFill(['status' => CustomerReward::STATUS_UNKNOWN])->save();

        $this->actingAs($this->manager())
            ->get(route('rewards.manage.show', $reward))
            ->assertOk()
            ->assertDontSee('Resend claim link')
            ->assertSee('still being confirmed');
    }
}
