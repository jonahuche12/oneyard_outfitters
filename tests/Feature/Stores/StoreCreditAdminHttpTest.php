<?php

namespace Tests\Feature\Stores;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditAdminHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['stores.credit_cap' => 1000, 'stores.credit_person_limit' => 500]);
    }

    public function test_managers_and_viewers_can_open_the_page_and_others_cannot(): void
    {
        $this->offer();
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);
        $plain = User::factory()->create(['is_active' => true]);

        $this->actingAs($manager)->get(route('store-credit.manage.index'))->assertOk()->assertSee('Store credit approvals')->assertSee('Ada Obi');
        $this->actingAs($viewer)->get(route('store-credit.manage.index'))->assertOk()->assertSee('Ada Obi');
        $this->actingAs($plain)->get(route('store-credit.manage.index'))->assertForbidden();

        auth()->logout();
        $this->get(route('store-credit.manage.index'))->assertRedirect();
    }

    public function test_the_tabs_filter_by_status(): void
    {
        $this->offer(['person_name' => 'Waiting Person']);
        $this->offer(['person_name' => 'Approved Person', 'status' => StoreCreditOffer::STATUS_APPROVED]);
        $this->offer(['person_name' => 'Sent Person', 'status' => StoreCreditOffer::STATUS_DISPATCHED]);
        $this->offer(['person_name' => 'Closed Person', 'status' => StoreCreditOffer::STATUS_REJECTED]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($manager)->get(route('store-credit.manage.index'))
            ->assertSee('Waiting Person')->assertSee('Approved Person')
            ->assertDontSee('Sent Person')->assertDontSee('Closed Person');

        $this->actingAs($manager)->get(route('store-credit.manage.index', ['tab' => 'dispatched']))
            ->assertSee('Sent Person')->assertDontSee('Waiting Person');

        $this->actingAs($manager)->get(route('store-credit.manage.index', ['tab' => 'all']))
            ->assertSee('Closed Person')->assertSee('Sent Person');
    }

    public function test_the_full_account_number_shows_only_to_a_dispatcher_on_an_approved_offer(): void
    {
        $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);

        $this->actingAs($manager)->get(route('store-credit.manage.index'))
            ->assertSee('0123456789')->assertSee('Record dispatch');

        $this->actingAs($viewer)->get(route('store-credit.manage.index'))
            ->assertDontSee('0123456789')->assertDontSee('Record dispatch')->assertSee('ending 6789');
    }

    public function test_buttons_are_hidden_from_a_manager_who_staffs_the_store(): void
    {
        $offer = $this->offer();
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $this->enroll($manager, $offer->store);

        $this->actingAs($manager)->get(route('store-credit.manage.index'))
            ->assertOk()->assertSee('Ada Obi')
            ->assertDontSee('credit-approve-'.$offer->id)
            ->assertDontSee('credit-reject-'.$offer->id);
    }

    public function test_approving_over_http(): void
    {
        $offer = $this->offer();
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($manager)->post(route('store-credit.manage.approve', $offer))
            ->assertRedirect(route('store-credit.manage.index'))->assertSessionHas('status');

        $this->assertSame('approved', $offer->fresh()->status);
    }

    public function test_approving_is_forbidden_for_store_staff_non_managers_and_the_wrong_status(): void
    {
        $offer = $this->offer();
        $staffManager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $this->enroll($staffManager, $offer->store);
        $plain = User::factory()->create(['is_active' => true]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $dispatched = $this->offer(['status' => StoreCreditOffer::STATUS_DISPATCHED]);

        $this->actingAs($staffManager)->post(route('store-credit.manage.approve', $offer))->assertForbidden();
        $this->actingAs($plain)->post(route('store-credit.manage.approve', $offer))->assertForbidden();
        $this->actingAs($manager)->post(route('store-credit.manage.approve', $dispatched))->assertForbidden();

        $this->assertSame('submitted', $offer->fresh()->status);
    }

    public function test_rejecting_needs_a_reason(): void
    {
        $offer = $this->offer();
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($manager)->from(route('store-credit.manage.index'))
            ->post(route('store-credit.manage.reject', $offer), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');
        $this->assertSame('submitted', $offer->fresh()->status);

        $this->actingAs($manager)->post(route('store-credit.manage.reject', $offer), ['reason' => 'The details could not be verified.'])
            ->assertRedirect(route('store-credit.manage.index'));
        $this->assertSame('rejected', $offer->fresh()->status);
    }

    public function test_dispatching_over_http_saves_the_receipt(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($manager)->post(route('store-credit.manage.dispatch', $offer), [
            'receipt' => UploadedFile::fake()->create('proof.jpg', 50, 'image/jpeg'),
            'dispatch_reference' => 'TRF-0001',
        ])->assertRedirect(route('store-credit.manage.index', ['tab' => 'dispatched']))->assertSessionHas('status');

        $fresh = $offer->fresh();

        $this->assertSame('dispatched', $fresh->status);
        $this->assertTrue(Storage::disk('local')->exists($fresh->dispatch_receipt_path));
    }

    public function test_dispatching_without_a_receipt_changes_nothing(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($manager)->from(route('store-credit.manage.index'))
            ->post(route('store-credit.manage.dispatch', $offer), ['dispatch_reference' => 'TRF-0001'])
            ->assertSessionHasErrors('receipt');

        $this->assertSame('approved', $offer->fresh()->status);
    }

    public function test_the_receipt_is_served_to_managers_and_viewers_only(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_DISPATCHED]);
        Storage::disk('local')->put('store-credit-receipts/'.$offer->id.'/proof.jpg', 'image-bytes');
        $offer->forceFill(['dispatch_receipt_path' => 'store-credit-receipts/'.$offer->id.'/proof.jpg'])->save();

        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);
        $member = $this->enroll(User::factory()->create(['is_active' => true]), $offer->store);
        $plain = User::factory()->create(['is_active' => true]);

        $this->actingAs($manager)->get(route('store-credit.manage.receipt', $offer))
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($viewer)->get(route('store-credit.manage.receipt', $offer))->assertOk();
        $this->actingAs($member)->get(route('store-credit.manage.receipt', $offer))->assertForbidden();
        $this->actingAs($plain)->get(route('store-credit.manage.receipt', $offer))->assertForbidden();
    }

    public function test_a_missing_receipt_is_a_404(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_DISPATCHED]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($manager)->get(route('store-credit.manage.receipt', $offer))->assertNotFound();

        $offer->forceFill(['dispatch_receipt_path' => 'store-credit-receipts/'.$offer->id.'/gone.jpg'])->save();

        $this->actingAs($manager)->get(route('store-credit.manage.receipt', $offer))->assertNotFound();
    }

    private function offer(array $override = []): StoreCreditOffer
    {
        $store = Store::query()->create([
            'name' => 'Manage Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        return StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => User::factory()->create(['is_active' => true])->id,
            'status' => StoreCreditOffer::STATUS_SUBMITTED,
            'amount' => '100.00',
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => '100.00',
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'phone_normalized' => '2348031234567',
            'person_email' => 'person@example.com',
            'person_address' => '12 Market Road, Benin City',
            'bank_code' => '058',
            'account_name' => 'Ada Obi',
            'account_number' => '0123456789',
            'account_last_four' => '6789',
            'consent_terms_version' => 'v1-test',
            'consented_at' => now(),
            'submitted_at' => now(),
        ], $override))->load('store');
    }

    private function enroll(User $user, Store $store): User
    {
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $user->id,
        ]);

        return $user;
    }

    private function userWith(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::factory()->create([
            'name' => 'Manage Role '.uniqid(),
            'slug' => 'manage-role-'.uniqid(),
        ]);

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }
}
