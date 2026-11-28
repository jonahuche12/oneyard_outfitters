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
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class StoreCreditOfferPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_members_can_create_and_others_cannot(): void
    {
        $store = $this->makeStore();
        $coordinator = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->assign($store, StoreStaff::ROLE_ASSISTANT);
        $outsider = User::factory()->create(['is_active' => true]);
        $inactive = $this->assign($store, StoreStaff::ROLE_ASSISTANT, ['is_active' => false]);

        $this->assertTrue($this->can($coordinator, 'create', [StoreCreditOffer::class, $store]));
        $this->assertTrue($this->can($assistant, 'create', [StoreCreditOffer::class, $store]));
        $this->assertFalse($this->can($outsider, 'create', [StoreCreditOffer::class, $store]));
        $this->assertFalse($this->can($inactive, 'create', [StoreCreditOffer::class, $store]));

        $store->forceFill(['is_active' => false])->save();

        $this->assertFalse($this->can($coordinator, 'create', [StoreCreditOffer::class, $store->fresh()]));
    }

    public function test_viewing_is_limited_to_managers_viewers_and_own_store_staff(): void
    {
        $offer = $this->offer();
        $store = $offer->store;
        $member = $this->assign($store, StoreStaff::ROLE_ASSISTANT);
        $otherMember = $this->assign($this->makeStore(), StoreStaff::ROLE_COORDINATOR);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);
        $plain = User::factory()->create(['is_active' => true]);

        $this->assertTrue($this->can($member, 'view', $offer));
        $this->assertTrue($this->can($manager, 'view', $offer));
        $this->assertTrue($this->can($viewer, 'view', $offer));
        $this->assertFalse($this->can($otherMember, 'view', $offer));
        $this->assertFalse($this->can($plain, 'view', $offer));

        $this->assertTrue($this->can($viewer, 'viewAny', StoreCreditOffer::class));
        $this->assertTrue($this->can($manager, 'viewStore', [StoreCreditOffer::class, $store]));
        $this->assertTrue($this->can($member, 'viewStore', [StoreCreditOffer::class, $store]));
        $this->assertFalse($this->can($member, 'viewAny', StoreCreditOffer::class));
        $this->assertFalse($this->can($otherMember, 'viewStore', [StoreCreditOffer::class, $store]));
    }

    public function test_inactive_manager_is_denied_viewing(): void
    {
        $offer = $this->offer();
        $inactive = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION, ['is_active' => false]);

        $this->assertFalse($this->can($inactive, 'view', $offer));
        $this->assertFalse($this->can($inactive, 'viewAny', StoreCreditOffer::class));
    }

    public function test_resend_only_while_awaiting_person_and_only_by_store_staff(): void
    {
        $offer = $this->offer();
        $member = $this->assign($offer->store, StoreStaff::ROLE_COORDINATOR);
        $outsider = $this->assign($this->makeStore(), StoreStaff::ROLE_COORDINATOR);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->assertTrue($this->can($member, 'resend', $offer));
        $this->assertFalse($this->can($outsider, 'resend', $offer));
        $this->assertFalse($this->can($manager, 'resend', $offer));

        $offer->forceFill(['status' => StoreCreditOffer::STATUS_SUBMITTED])->save();

        $this->assertFalse($this->can($member, 'resend', $offer->fresh()));
    }

    public function test_manager_can_approve_and_reject_a_submitted_offer(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_SUBMITTED]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->assertTrue($this->can($manager, 'approve', $offer));
        $this->assertTrue($this->can($manager, 'reject', $offer));
    }

    public function test_approve_and_reject_require_submitted_status(): void
    {
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        foreach ([
            StoreCreditOffer::STATUS_AWAITING_PERSON,
            StoreCreditOffer::STATUS_APPROVED,
            StoreCreditOffer::STATUS_DISPATCHED,
            StoreCreditOffer::STATUS_REJECTED,
        ] as $status) {
            $offer = $this->offer(['status' => $status]);

            $this->assertFalse($this->can($manager, 'approve', $offer), "approve on $status");
            $this->assertFalse($this->can($manager, 'reject', $offer), "reject on $status");
        }
    }

    public function test_dispatch_requires_approved_status(): void
    {
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->assertTrue($this->can($manager, 'dispatch', $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED])));
        $this->assertFalse($this->can($manager, 'dispatch', $this->offer(['status' => StoreCreditOffer::STATUS_SUBMITTED])));
        $this->assertFalse($this->can($manager, 'dispatch', $this->offer(['status' => StoreCreditOffer::STATUS_DISPATCHED])));
    }

    public function test_manager_who_staffs_the_store_cannot_approve_reject_or_dispatch(): void
    {
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $submitted = $this->offer(['status' => StoreCreditOffer::STATUS_SUBMITTED]);
        $approved = $this->offer([
            'store_id' => $submitted->store_id,
            'status' => StoreCreditOffer::STATUS_APPROVED,
        ]);
        $this->enroll($manager, $submitted->store, StoreStaff::ROLE_ASSISTANT);

        $this->assertFalse($this->can($manager, 'approve', $submitted));
        $this->assertFalse($this->can($manager, 'reject', $submitted));
        $this->assertFalse($this->can($manager, 'dispatch', $approved));
    }

    public function test_store_staff_without_the_permission_cannot_approve(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_SUBMITTED]);
        $member = $this->assign($offer->store, StoreStaff::ROLE_COORDINATOR);

        $this->assertFalse($this->can($member, 'approve', $offer));
    }

    public function test_approve_and_dispatch_are_denied_for_an_inactive_store(): void
    {
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $submitted = $this->offer(['status' => StoreCreditOffer::STATUS_SUBMITTED]);
        $approved = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $submitted->store->forceFill(['is_active' => false])->save();
        $approved->store->forceFill(['is_active' => false])->save();

        $this->assertFalse($this->can($manager, 'approve', $submitted->fresh()));
        $this->assertFalse($this->can($manager, 'dispatch', $approved->fresh()));
        $this->assertTrue($this->can($manager, 'reject', $submitted->fresh()));
    }

    public function test_cancel_by_creator_or_manager_in_allowed_statuses_only(): void
    {
        $store = $this->makeStore();
        $creator = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $other = $this->assign($store, StoreStaff::ROLE_ASSISTANT);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $awaiting = $this->offer(['store_id' => $store->id, 'created_by' => $creator->id]);
        $submitted = $this->offer([
            'store_id' => $store->id,
            'created_by' => $creator->id,
            'status' => StoreCreditOffer::STATUS_SUBMITTED,
        ]);
        $approved = $this->offer([
            'store_id' => $store->id,
            'created_by' => $creator->id,
            'status' => StoreCreditOffer::STATUS_APPROVED,
        ]);

        $this->assertTrue($this->can($creator, 'cancel', $awaiting));
        $this->assertTrue($this->can($creator, 'cancel', $submitted));
        $this->assertTrue($this->can($manager, 'cancel', $awaiting));
        $this->assertFalse($this->can($other, 'cancel', $awaiting));
        $this->assertFalse($this->can($creator, 'cancel', $approved));
        $this->assertFalse($this->can($manager, 'cancel', $approved));
    }

    public function test_repayments_only_on_dispatched_offers_by_store_staff(): void
    {
        $dispatched = $this->offer(['status' => StoreCreditOffer::STATUS_DISPATCHED]);
        $approved = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $member = $this->assign($dispatched->store, StoreStaff::ROLE_ASSISTANT);
        $memberOfApproved = $this->assign($approved->store, StoreStaff::ROLE_ASSISTANT);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->assertTrue($this->can($member, 'recordRepayment', $dispatched));
        $this->assertFalse($this->can($memberOfApproved, 'recordRepayment', $approved));
        $this->assertFalse($this->can($manager, 'recordRepayment', $dispatched));
    }

    private function can(User $user, string $ability, mixed $arguments): bool
    {
        return Gate::forUser($user)->allows($ability, $arguments);
    }

    private function offer(array $attributes = []): StoreCreditOffer
    {
        $store = isset($attributes['store_id'])
            ? Store::query()->findOrFail($attributes['store_id'])
            : $this->makeStore();

        $creator = isset($attributes['created_by'])
            ? User::query()->findOrFail($attributes['created_by'])
            : User::factory()->create(['is_active' => true]);

        return StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => $creator->id,
            'status' => StoreCreditOffer::STATUS_AWAITING_PERSON,
            'amount' => '10000.00',
            'commission_percent' => '10.00',
            'commission_amount' => '1000.00',
            'repayable_amount' => '11000.00',
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Test Person',
            'person_phone' => '08030000000',
            'phone_normalized' => '2348030000000',
        ], $attributes));
    }

    private function userWith(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['is_active' => true], $attributes));

        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::factory()->create([
            'name' => 'Credit Role '.uniqid(),
            'slug' => 'credit-role-'.uniqid(),
        ]);

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }

    private function makeStore(array $attributes = []): Store
    {
        return Store::query()->create(array_merge([
            'name' => 'Credit Policy Store '.str()->random(8),
            'code' => strtoupper(fake()->unique()->bothify('CP###??')),
            'is_active' => true,
        ], $attributes));
    }

    private function assign(Store $store, string $role, array $userAttributes = []): User
    {
        $user = User::factory()->create(array_merge(['is_active' => true], $userAttributes));

        return $this->enroll($user, $store, $role);
    }

    private function enroll(User $user, Store $store, string $role): User
    {
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
        ]);

        return $user;
    }
}
