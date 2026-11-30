<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CreateStoreCreditOffer;
use App\Jobs\SendStoreCreditOfferSubmittedNotice;
use App\Mail\StoreCreditOfferSubmittedNotice;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditOfferSubmittedNoticeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'stores.credit_cap' => 1000,
            'stores.credit_person_limit' => 500,
            'stores.credit_terms_version' => 'v1-test',
        ]);
    }

    public function test_a_successful_submission_queues_one_notice_per_eligible_admin(): void
    {
        Queue::fake();

        [$offer, $token, $store] = $this->offer();
        $admin = $this->manager();
        $other = $this->manager();
        $this->manager(['is_active' => false]);
        $staffAdmin = $this->manager();
        $this->enroll($staffAdmin, $store, StoreStaff::ROLE_ASSISTANT);

        $this->post(route('store-credit.public.submit', $token), $this->payload())->assertSessionHasNoErrors();

        Queue::assertPushed(SendStoreCreditOfferSubmittedNotice::class, 2);
        Queue::assertPushed(SendStoreCreditOfferSubmittedNotice::class, fn ($job) => $job->recipient->is($admin));
        Queue::assertPushed(SendStoreCreditOfferSubmittedNotice::class, fn ($job) => $job->recipient->is($other));
        Queue::assertNotPushed(SendStoreCreditOfferSubmittedNotice::class, fn ($job) => $job->recipient->is($staffAdmin));
    }

    public function test_a_failed_submission_queues_nothing(): void
    {
        Queue::fake();

        [$offer, $token] = $this->offer();
        $this->manager();

        $this->post(route('store-credit.public.submit', $token), $this->payload(['consent' => null]))
            ->assertSessionHasErrors('consent');

        Queue::assertNothingPushed();
    }

    public function test_the_notice_is_sent_and_never_contains_the_account_number_or_address(): void
    {
        Mail::fake();

        [$offer, $token] = $this->offer();
        $admin = $this->manager();

        // Queue::fake keeps the notice from running during the post (the test queue is synchronous).
        Queue::fake();
        $this->post(route('store-credit.public.submit', $token), $this->payload());

        (new SendStoreCreditOfferSubmittedNotice($offer->fresh(), $admin))->handle();

        Mail::assertSent(StoreCreditOfferSubmittedNotice::class, 1);
        Mail::assertSent(StoreCreditOfferSubmittedNotice::class, fn ($mail) => $mail->hasTo($admin->email));

        $html = (new StoreCreditOfferSubmittedNotice($offer->fresh(['store'])))->render();

        $this->assertStringContainsString('Ada Obi', $html);
        $this->assertStringNotContainsString('ending 6789', $html);
        $this->assertStringContainsString('Version v1-test', $html);
        $this->assertStringContainsString(route('stores.credit.index', $offer->store), $html);
        $this->assertStringNotContainsString('0123456789', $html);
        $this->assertStringNotContainsString('12 Market Road', $html);
        $this->assertStringNotContainsString($token, $html);
    }

    public function test_the_job_skips_an_offer_that_is_no_longer_waiting_or_an_inactive_recipient(): void
    {
        Mail::fake();

        [$offer, $token] = $this->offer();
        $admin = $this->manager();
        Queue::fake();
        $this->post(route('store-credit.public.submit', $token), $this->payload());

        $offer->fresh()->forceFill(['status' => StoreCreditOffer::STATUS_CANCELLED])->save();
        (new SendStoreCreditOfferSubmittedNotice($offer->fresh(), $admin))->handle();

        $offer->fresh()->forceFill(['status' => StoreCreditOffer::STATUS_SUBMITTED])->save();
        $admin->forceFill(['is_active' => false])->save();
        (new SendStoreCreditOfferSubmittedNotice($offer->fresh(), $admin))->handle();

        Mail::assertNothingSent();
    }

    public function test_a_queue_failure_does_not_undo_the_submission(): void
    {
        [$offer, $token] = $this->offer();
        $this->manager();

        // Make the queue throw when the notice is dispatched.
        Queue::shouldReceive('push')->andThrow(new \RuntimeException('queue down'));

        $this->post(route('store-credit.public.submit', $token), $this->payload())
            ->assertRedirect(route('store-credit.public.show', $token));

        $this->assertSame('submitted', $offer->fresh()->status);
    }

    /** @return array{0: StoreCreditOffer, 1: string, 2: Store} */
    private function offer(): array
    {
        $store = Store::query()->create([
            'name' => 'Notice Submit Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
        $member = $this->enroll(User::factory()->create(['is_active' => true]), $store);

        $result = app(CreateStoreCreditOffer::class)->execute($member, $store, [
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'person_email' => 'person@example.com',
            'amount' => '100.00',
            'commission_percent' => null,
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        return [$result['offer']->load('store'), $result['token'], $store];
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'person_address' => '12 Market Road, Benin City',
            'bank_code' => '058',
            'account_name' => 'Ada Obi',
            'account_number' => '0123456789',
            'consent' => '1',
        ], $override);
    }

    private function enroll(User $user, Store $store, string $role = StoreStaff::ROLE_COORDINATOR): User
    {
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $user->id,
        ]);

        return $user;
    }

    private function manager(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['is_active' => true], $attributes));

        $permission = Permission::query()->firstOrCreate(
            ['slug' => StoreCreditOfferPolicy::MANAGE_PERMISSION],
            ['name' => StoreCreditOfferPolicy::MANAGE_PERMISSION]
        );
        $role = Role::factory()->create([
            'name' => 'Credit Manager '.uniqid(),
            'slug' => 'credit-manager-'.uniqid(),
        ]);

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }
}
