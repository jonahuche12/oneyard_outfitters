<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\ApproveStoreCreditOffer;
use App\Actions\Stores\DispatchStoreCreditOffer;
use App\Actions\Stores\RejectStoreCreditOffer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use App\Support\Stores\StoreCreditCapCalculator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreCreditApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['stores.credit_cap' => 1000, 'stores.credit_person_limit' => 500]);
    }

    public function test_manager_approves_a_submitted_offer_and_an_event_is_recorded(): void
    {
        $offer = $this->offer();
        $manager = $this->manager();

        $result = app(ApproveStoreCreditOffer::class)->execute($manager, $offer);

        $this->assertSame('approved', $result->fresh()->status);
        $this->assertSame($manager->id, $result->fresh()->approved_by);
        $this->assertNotNull($result->fresh()->approved_at);
        $this->assertSame(1, $offer->events()->where('event_type', 'approved')->count());
    }

    public function test_approval_is_refused_for_the_wrong_status_non_managers_and_store_staff(): void
    {
        $manager = $this->manager();

        foreach ([
            StoreCreditOffer::STATUS_AWAITING_PERSON,
            StoreCreditOffer::STATUS_APPROVED,
            StoreCreditOffer::STATUS_DISPATCHED,
            StoreCreditOffer::STATUS_REJECTED,
        ] as $status) {
            $this->assertDenied(fn () => app(ApproveStoreCreditOffer::class)->execute($manager, $this->offer(['status' => $status])));
        }

        $plain = User::factory()->create(['is_active' => true]);
        $this->assertDenied(fn () => app(ApproveStoreCreditOffer::class)->execute($plain, $this->offer()));

        $staffManager = $this->manager();
        $offer = $this->offer();
        $this->enroll($staffManager, $offer->store, StoreStaff::ROLE_ASSISTANT);
        $this->assertDenied(fn () => app(ApproveStoreCreditOffer::class)->execute($staffManager, $offer));

        $inactive = $this->manager(['is_active' => false]);
        $this->assertDenied(fn () => app(ApproveStoreCreditOffer::class)->execute($inactive, $this->offer()));
    }

    public function test_approval_rechecks_the_store_cap(): void
    {
        $offer = $this->offer(['amount' => '400.00']);

        // Other credit now uses 700 of the 1000 cap, leaving 300 for a 400 offer.
        StoreCreditOffer::query()->create($this->raw($offer->store, '700.00', '2348039990001'));

        $this->expectException(ValidationException::class);

        try {
            app(ApproveStoreCreditOffer::class)->execute($this->manager(), $offer);
        } finally {
            $this->assertSame('submitted', $offer->fresh()->status);
        }
    }

    public function test_approval_rechecks_the_person_limit(): void
    {
        $offer = $this->offer(['amount' => '100.00', 'phone_normalized' => '2348039999999']);
        $other = $this->store();

        StoreCreditOffer::query()->create($this->raw($other, '450.00', '2348039999999'));

        $this->expectException(ValidationException::class);

        try {
            app(ApproveStoreCreditOffer::class)->execute($this->manager(), $offer);
        } finally {
            $this->assertSame('submitted', $offer->fresh()->status);
        }
    }

    public function test_reject_needs_a_reason_kills_the_link_and_frees_the_cap(): void
    {
        $offer = $this->offer(['amount' => '400.00']);
        $manager = $this->manager();
        $credit = app(StoreCreditCapCalculator::class);

        $this->assertSame('400.00', $credit->capUsed($offer->store));

        foreach (['', 'short'] as $bad) {
            try {
                app(RejectStoreCreditOffer::class)->execute($manager, $offer, ['reason' => $bad]);
                $this->fail('A short reason must be refused.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('reason', $e->errors());
            }
        }

        $this->assertSame('submitted', $offer->fresh()->status);

        app(RejectStoreCreditOffer::class)->execute($manager, $offer, ['reason' => 'Details could not be verified.']);

        $fresh = $offer->fresh();

        $this->assertSame('rejected', $fresh->status);
        $this->assertNull($fresh->token_hash);
        $this->assertSame('Details could not be verified.', $fresh->rejection_reason);
        $this->assertSame(1, $fresh->events()->where('event_type', 'rejected')->count());
        $this->assertSame('0.00', $credit->capUsed($fresh->store));
    }

    public function test_reject_is_refused_for_store_staff_and_the_wrong_status(): void
    {
        $staffManager = $this->manager();
        $offer = $this->offer();
        $this->enroll($staffManager, $offer->store, StoreStaff::ROLE_COORDINATOR);

        $this->assertDenied(fn () => app(RejectStoreCreditOffer::class)->execute($staffManager, $offer, ['reason' => 'Not allowed here.']));
        $this->assertDenied(fn () => app(RejectStoreCreditOffer::class)->execute(
            $this->manager(),
            $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]),
            ['reason' => 'Already approved.']
        ));
    }

    public function test_dispatch_stores_the_receipt_privately_and_snapshots_without_the_full_account_number(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $manager = $this->manager();

        $result = app(DispatchStoreCreditOffer::class)->execute($manager, $offer, [
            'receipt' => UploadedFile::fake()->create('proof.jpg', 50, 'image/jpeg'),
            'dispatch_reference' => 'TRF-20261128-001',
        ]);

        $fresh = $result->fresh();

        $this->assertSame('dispatched', $fresh->status);
        $this->assertSame($manager->id, $fresh->dispatched_by);
        $this->assertSame('TRF-20261128-001', $fresh->dispatch_reference);
        $this->assertStringStartsWith('store-credit-receipts/'.$offer->id.'/', $fresh->dispatch_receipt_path);
        $this->assertStringEndsWith('.jpg', $fresh->dispatch_receipt_path);
        $this->assertTrue(Storage::disk('local')->exists($fresh->dispatch_receipt_path));

        $snapshot = $fresh->dispatch_account_snapshot;
        $this->assertSame('Guaranty Trust Bank', $snapshot['bank_name']);
        $this->assertSame('6789', $snapshot['account_last_four']);
        $this->assertStringNotContainsString('0123456789', json_encode($snapshot));
        $this->assertStringNotContainsString('0123456789', (string) DB::table('store_credit_offers')->where('id', $offer->id)->value('dispatch_account_snapshot'));

        $event = $fresh->events()->where('event_type', 'dispatched')->firstOrFail();
        $this->assertSame('TRF-20261128-001', $event->details['reference']);
    }

    public function test_dispatch_does_not_change_the_credit_cap_usage(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED, 'amount' => '300.00']);
        $credit = app(StoreCreditCapCalculator::class);

        $before = $credit->capUsed($offer->store);

        app(DispatchStoreCreditOffer::class)->execute($this->manager(), $offer, [
            'receipt' => UploadedFile::fake()->create('proof.png', 50, 'image/png'),
            'dispatch_reference' => 'TRF-1',
        ]);

        $this->assertSame($before, $credit->capUsed($offer->fresh()->store));
    }

    public function test_dispatch_needs_a_valid_receipt_and_reference_and_leaves_the_offer_untouched(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $manager = $this->manager();

        $cases = [
            'no receipt' => [['dispatch_reference' => 'TRF-1'], 'receipt'],
            'pdf receipt' => [['receipt' => UploadedFile::fake()->create('proof.pdf', 50, 'application/pdf'), 'dispatch_reference' => 'TRF-1'], 'receipt'],
            'too large' => [['receipt' => UploadedFile::fake()->create('proof.jpg', 6000, 'image/jpeg'), 'dispatch_reference' => 'TRF-1'], 'receipt'],
            'no reference' => [['receipt' => UploadedFile::fake()->create('proof.jpg', 50, 'image/jpeg')], 'dispatch_reference'],
        ];

        foreach ($cases as $label => [$data, $key]) {
            try {
                app(DispatchStoreCreditOffer::class)->execute($manager, $offer, $data);
                $this->fail("Expected a refusal for: $label");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($key, $e->errors(), $label);
            }
        }

        $this->assertSame('approved', $offer->fresh()->status);
        $this->assertNull($offer->fresh()->dispatch_receipt_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_dispatch_is_refused_for_the_wrong_status_non_managers_and_store_staff(): void
    {
        $data = fn () => [
            'receipt' => UploadedFile::fake()->create('proof.jpg', 50, 'image/jpeg'),
            'dispatch_reference' => 'TRF-1',
        ];

        $this->assertDenied(fn () => app(DispatchStoreCreditOffer::class)->execute(
            $this->manager(), $this->offer(['status' => StoreCreditOffer::STATUS_SUBMITTED]), $data()
        ));

        $this->assertDenied(fn () => app(DispatchStoreCreditOffer::class)->execute(
            User::factory()->create(['is_active' => true]), $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]), $data()
        ));

        $staffManager = $this->manager();
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $this->enroll($staffManager, $offer->store, StoreStaff::ROLE_ASSISTANT);
        $this->assertDenied(fn () => app(DispatchStoreCreditOffer::class)->execute($staffManager, $offer, $data()));

        $this->assertSame('approved', $offer->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_offer_cannot_be_dispatched_twice(): void
    {
        $offer = $this->offer(['status' => StoreCreditOffer::STATUS_APPROVED]);
        $manager = $this->manager();
        $data = fn () => [
            'receipt' => UploadedFile::fake()->create('proof.jpg', 50, 'image/jpeg'),
            'dispatch_reference' => 'TRF-1',
        ];

        app(DispatchStoreCreditOffer::class)->execute($manager, $offer, $data());

        $this->assertDenied(fn () => app(DispatchStoreCreditOffer::class)->execute($manager, $offer, $data()));
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    private function assertDenied(callable $call): void
    {
        try {
            $call();
            $this->fail('Expected the action to be denied.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }

    private function offer(array $override = []): StoreCreditOffer
    {
        $store = $this->store();
        $creator = User::factory()->create(['is_active' => true]);

        return StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => $creator->id,
            'status' => StoreCreditOffer::STATUS_SUBMITTED,
            'amount' => '100.00',
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => $override['amount'] ?? '100.00',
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
            'token_hash' => hash('sha256', Str::random(48)),
            'consent_terms_version' => 'v1-test',
            'consented_at' => now(),
            'submitted_at' => now(),
        ], $override))->load('store');
    }

    private function raw(Store $store, string $amount, string $phone): array
    {
        return [
            'store_id' => $store->id,
            'created_by' => User::factory()->create(['is_active' => true])->id,
            'status' => StoreCreditOffer::STATUS_APPROVED,
            'amount' => $amount,
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => $amount,
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Other Person',
            'person_phone' => '08030000000',
            'phone_normalized' => $phone,
        ];
    }

    private function store(): Store
    {
        return Store::query()->create([
            'name' => 'Approval Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
    }

    private function enroll(User $user, Store $store, string $role): void
    {
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $user->id,
        ]);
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
