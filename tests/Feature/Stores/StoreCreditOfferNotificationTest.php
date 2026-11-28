<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CreateStoreCreditOffer;
use App\Actions\Stores\NotifyStoreCreditOfferCreated;
use App\Jobs\SendStoreCreditOfferAdminNotice;
use App\Jobs\SendStoreCreditOfferEmail;
use App\Mail\StoreCreditOfferCreatedNotice;
use App\Mail\StoreCreditOfferInvitation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditOfferNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifying_queues_one_offer_job_and_one_notice_per_eligible_admin(): void
    {
        Queue::fake();

        $store = $this->makeStore();
        $creator = $this->member($store);
        $admin = $this->manager();
        $otherAdmin = $this->manager();
        $this->manager(['is_active' => false]);
        $staffAdmin = $this->manager();
        $this->enroll($staffAdmin, $store, StoreStaff::ROLE_ASSISTANT);
        User::factory()->create(['is_active' => true]);

        ['offer' => $offer, 'token' => $token] = $this->createOffer($store, $creator);

        app(NotifyStoreCreditOfferCreated::class)->execute($offer, $token);

        Queue::assertPushed(SendStoreCreditOfferEmail::class, 1);
        Queue::assertPushed(SendStoreCreditOfferEmail::class, fn ($job) => $job->token === $token);
        Queue::assertPushed(SendStoreCreditOfferAdminNotice::class, 2);
        Queue::assertPushed(SendStoreCreditOfferAdminNotice::class, fn ($job) => $job->recipient->is($admin));
        Queue::assertPushed(SendStoreCreditOfferAdminNotice::class, fn ($job) => $job->recipient->is($otherAdmin));
        Queue::assertNotPushed(SendStoreCreditOfferAdminNotice::class, fn ($job) => $job->recipient->is($staffAdmin));
    }

    public function test_offer_job_is_encrypted_rate_limited_and_sends_the_link_then_marks_it_sent(): void
    {
        Mail::fake();

        $store = $this->makeStore();
        ['offer' => $offer, 'token' => $token] = $this->createOffer($store, $this->member($store));

        $job = new SendStoreCreditOfferEmail($offer, $token);

        $this->assertInstanceOf(ShouldBeEncrypted::class, $job);
        $this->assertInstanceOf(RateLimited::class, $job->middleware()[0]);

        $job->handle();

        Mail::assertSent(StoreCreditOfferInvitation::class, fn ($mail) => $mail->hasTo('person@example.com')
            && str_contains($mail->offerUrl, $token));
        $this->assertNotNull($offer->fresh()->last_sent_at);
    }

    public function test_offer_job_does_not_send_twice(): void
    {
        Mail::fake();

        $store = $this->makeStore();
        ['offer' => $offer, 'token' => $token] = $this->createOffer($store, $this->member($store));

        (new SendStoreCreditOfferEmail($offer, $token))->handle();
        (new SendStoreCreditOfferEmail($offer, $token))->handle();

        Mail::assertSent(StoreCreditOfferInvitation::class, 1);
    }

    public function test_offer_job_skips_when_status_token_or_expiry_no_longer_match(): void
    {
        Mail::fake();

        $store = $this->makeStore();
        $creator = $this->member($store);

        ['offer' => $moved, 'token' => $movedToken] = $this->createOffer($store, $creator);
        $moved->forceFill(['status' => StoreCreditOffer::STATUS_CANCELLED])->save();

        ['offer' => $replaced, 'token' => $oldToken] = $this->createOffer($store, $creator, ['person_phone' => '08030000002']);
        $replaced->forceFill(['token_hash' => CreateStoreCreditOffer::hash('a-newer-token')])->save();

        ['offer' => $expired, 'token' => $expiredToken] = $this->createOffer($store, $creator, ['person_phone' => '08030000003']);
        $expired->forceFill(['token_expires_at' => now()->subMinute()])->save();

        (new SendStoreCreditOfferEmail($moved, $movedToken))->handle();
        (new SendStoreCreditOfferEmail($replaced, $oldToken))->handle();
        (new SendStoreCreditOfferEmail($expired, $expiredToken))->handle();

        Mail::assertNothingSent();
    }

    public function test_admin_notice_goes_to_an_active_admin_and_is_skipped_for_an_inactive_one(): void
    {
        Mail::fake();

        $store = $this->makeStore();
        ['offer' => $offer] = $this->createOffer($store, $this->member($store));
        $admin = $this->manager();

        (new SendStoreCreditOfferAdminNotice($offer, $admin))->handle();

        Mail::assertSent(StoreCreditOfferCreatedNotice::class, fn ($mail) => $mail->hasTo($admin->email));

        $admin->forceFill(['is_active' => false])->save();
        Mail::fake();

        (new SendStoreCreditOfferAdminNotice($offer, $admin))->handle();

        Mail::assertNothingSent();
    }

    public function test_mail_content_shows_the_amounts_and_the_link(): void
    {
        $store = $this->makeStore();
        ['offer' => $offer, 'token' => $token] = $this->createOffer($store, $this->member($store), [
            'amount' => '200.00',
            'commission_percent' => '10',
        ]);

        $url = route('store-credit.public.show', ['token' => $token]);
        $html = (new StoreCreditOfferInvitation($offer->fresh(['store']), $url))->render();

        $this->assertStringContainsString('₦200.00', $html);
        $this->assertStringContainsString('₦20.00', $html);
        $this->assertStringContainsString('₦220.00', $html);
        $this->assertStringContainsString($url, $html);

        $notice = (new StoreCreditOfferCreatedNotice($offer->fresh(['store', 'creator'])))->render();

        $this->assertStringContainsString('Ada Obi', $notice);
        $this->assertStringNotContainsString($token, $notice);
    }

    public function test_placeholder_public_route_is_a_404(): void
    {
        $this->get(route('store-credit.public.show', ['token' => 'anything']))->assertNotFound();
    }

    /** @return array{offer: StoreCreditOffer, token: string} */
    private function createOffer(Store $store, User $creator, array $override = []): array
    {
        config(['stores.credit_cap' => 1000000, 'stores.credit_person_limit' => 1000000]);

        return app(CreateStoreCreditOffer::class)->execute($creator, $store, array_merge([
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'person_email' => 'person@example.com',
            'amount' => '100.00',
            'commission_percent' => null,
            'due_date' => now()->addDays(10)->toDateString(),
        ], $override));
    }

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Notice Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
    }

    private function member(Store $store): User
    {
        return $this->enroll(User::factory()->create(['is_active' => true]), $store);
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
