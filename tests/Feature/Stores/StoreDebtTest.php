<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CancelStoreDebt;
use App\Actions\Stores\RecordStoreDebt;
use App\Actions\Stores\RecordStoreDebtPayment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDebt;
use App\Models\StoreDebtEvent;
use App\Models\StoreDebtPayment;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class StoreDebtTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_the_coordinator_records_a_debt_with_an_event_and_an_encrypted_account(): void
    {
        [$store, $coordinator] = $this->world();

        $debt = $this->record($coordinator, $store, [
            'bank_code' => '058', 'account_name' => 'Chidi Eze', 'account_number' => '0123456789',
            'due_date' => now()->addDays(20)->toDateString(), 'description' => 'Fabric supplied on credit',
        ]);

        $fresh = $debt->fresh();

        $this->assertSame('open', $fresh->status);
        $this->assertSame('Chidi', $fresh->creditor_name);
        $this->assertSame('1000.00', $fresh->amount);
        $this->assertSame('6789', $fresh->account_last_four);
        $this->assertSame('0123456789', $fresh->account_number);
        $this->assertNotSame('0123456789', DB::table('store_debts')->where('id', $debt->id)->value('account_number'));
        $this->assertArrayNotHasKey('account_number', $fresh->toArray());
        $this->assertSame(1, $fresh->events()->where('event_type', 'recorded')->count());
    }

    public function test_account_details_are_optional_but_all_or_nothing(): void
    {
        [$store, $coordinator] = $this->world();

        $plain = $this->record($coordinator, $store);
        $this->assertNull($plain->fresh()->account_number);
        $this->assertNull($plain->fresh()->account_last_four);

        $this->assertRefused(fn () => $this->record($coordinator, $store, ['account_number' => '0123456789']), 'bank_code');
        $this->assertRefused(fn () => $this->record($coordinator, $store, ['account_number' => '0123456789', 'bank_code' => '058']), 'account_name');
    }

    public function test_invalid_input_is_refused_and_writes_nothing(): void
    {
        [$store, $coordinator] = $this->world();

        $cases = [
            'no name' => [['creditor_name' => ''], 'creditor_name'],
            'no phone' => [['creditor_phone' => ''], 'creditor_phone'],
            'zero' => [['amount' => '0.00'], 'amount'],
            'three decimals' => [['amount' => '10.001'], 'amount'],
            'letters' => [['amount' => 'abc'], 'amount'],
            'past due date' => [['due_date' => now()->subDays(2)->toDateString()], 'due_date'],
            'bad date' => [['due_date' => '12/12/2026'], 'due_date'],
            'short account' => [['account_number' => '12345', 'bank_code' => '058', 'account_name' => 'X'], 'account_number'],
            'unknown bank' => [['account_number' => '0123456789', 'bank_code' => '999', 'account_name' => 'X'], 'bank_code'],
        ];

        foreach ($cases as $label => [$override, $key]) {
            $this->assertRefused(fn () => $this->record($coordinator, $store, $override), $key, $label);
        }

        $this->assertSame(0, StoreDebt::query()->count());
        $this->assertSame(0, StoreDebtEvent::query()->count());
    }

    public function test_only_the_active_coordinator_of_an_active_store_may_record_a_debt(): void
    {
        [$store, , $assistant] = $this->world();
        $outsider = User::factory()->create(['is_active' => true]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        [$otherStore, $otherCoordinator] = $this->world();

        foreach ([$assistant, $outsider, $manager, $otherCoordinator] as $who) {
            $this->assertDenied(fn () => $this->record($who, $store));
        }

        [$closedStore, $closedCoordinator] = $this->world();
        $closedStore->forceFill(['is_active' => false])->save();
        $this->assertDenied(fn () => $this->record($closedCoordinator, $closedStore->fresh()));

        [$sleepStore, $sleepCoordinator] = $this->world();
        $sleepCoordinator->forceFill(['is_active' => false])->save();
        $this->assertDenied(fn () => $this->record($sleepCoordinator, $sleepStore));

        $this->assertSame(0, StoreDebt::query()->count());
    }

    public function test_payments_reduce_the_balance_and_the_last_one_settles_the_debt(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->record($coordinator, $store);

        $result = $this->pay($coordinator, $debt, ['amount' => '400.00', 'reference' => 'TRF-1', 'note' => 'First part']);

        $this->assertSame('400.00', $result['payment']->fresh()->amount);
        $this->assertSame('600.00', $debt->fresh()->outstandingAmount());
        $this->assertSame('open', $debt->fresh()->status);
        $this->assertEqualsWithDelta(now()->timestamp, $result['payment']->fresh()->paid_at->timestamp, 60);

        $this->pay($coordinator, $debt->fresh(), ['amount' => '600.00']);

        $fresh = $debt->fresh();

        $this->assertSame('settled', $fresh->status);
        $this->assertNotNull($fresh->settled_at);
        $this->assertSame('0.00', $fresh->outstandingAmount());
        $this->assertSame(2, $fresh->events()->where('event_type', 'payment')->count());
        $this->assertSame(1, $fresh->events()->where('event_type', 'settled')->count());
    }

    public function test_more_than_the_balance_is_refused_and_a_settled_debt_takes_no_more(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->record($coordinator, $store);
        $this->pay($coordinator, $debt, ['amount' => '900.00']);

        $this->assertRefused(fn () => $this->pay($coordinator, $debt->fresh(), ['amount' => '100.01']), 'amount');

        $this->pay($coordinator, $debt->fresh(), ['amount' => '100.00']);

        $this->assertDenied(fn () => $this->pay($coordinator, $debt->fresh(), ['amount' => '1.00']));
        $this->assertSame(2, StoreDebtPayment::query()->count());
    }

    public function test_a_payment_needs_no_open_business_day_and_never_touches_daily_cash(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->record($coordinator, $store);

        $this->assertSame(0, StoreDailyCashRecord::query()->count());

        $this->pay($coordinator, $debt, ['amount' => '250.00']);

        $this->assertSame(0, StoreDailyCashRecord::query()->count());
        $this->assertSame(1, StoreDebtPayment::query()->count());
    }

    public function test_invalid_payment_input_is_refused(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->record($coordinator, $store);

        $cases = [
            'zero' => [['amount' => '0.00'], 'amount'],
            'negative' => [['amount' => '-5'], 'amount'],
            'three decimals' => [['amount' => '10.001'], 'amount'],
            'long reference' => [['reference' => str_repeat('x', 101)], 'reference'],
            'pdf receipt' => [['receipt' => UploadedFile::fake()->create('r.pdf', 50, 'application/pdf')], 'receipt'],
            'huge receipt' => [['receipt' => UploadedFile::fake()->create('r.jpg', 6000, 'image/jpeg')], 'receipt'],
        ];

        foreach ($cases as $label => [$override, $key]) {
            $this->assertRefused(fn () => $this->pay($coordinator, $debt, $override), $key, $label);
        }

        $this->assertSame(0, StoreDebtPayment::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_optional_receipt_is_stored_privately_with_a_detected_extension(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->record($coordinator, $store);

        $result = $this->pay($coordinator, $debt, [
            'amount' => '100.00',
            'receipt' => UploadedFile::fake()->create('proof.png', 50, 'image/png'),
        ]);

        $path = $result['payment']->fresh()->receipt_path;

        $this->assertStringStartsWith('store-debt-receipts/'.$debt->id.'/', $path);
        $this->assertStringEndsWith('.png', $path);
        $this->assertTrue(Storage::disk('local')->exists($path));

        $plain = $this->pay($coordinator, $debt->fresh(), ['amount' => '50.00']);
        $this->assertNull($plain['payment']->fresh()->receipt_path);
    }

    public function test_only_the_coordinator_may_record_payments(): void
    {
        [$store, $coordinator, $assistant] = $this->world();
        $debt = $this->record($coordinator, $store);
        $outsider = User::factory()->create(['is_active' => true]);
        [, $otherCoordinator] = $this->world();

        foreach ([$assistant, $outsider, $otherCoordinator] as $who) {
            $this->assertDenied(fn () => $this->pay($who, $debt, ['amount' => '10.00']));
        }

        $this->assertSame(0, StoreDebtPayment::query()->count());
    }

    public function test_cancelling_needs_a_reason_and_is_refused_once_paid(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->record($coordinator, $store);

        $this->assertRefused(fn () => app(CancelStoreDebt::class)->execute($coordinator, $debt, ['reason' => 'short']), 'reason');

        app(CancelStoreDebt::class)->execute($coordinator, $debt, ['reason' => 'Entered by mistake today.']);

        $fresh = $debt->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertNotNull($fresh->cancelled_at);
        $this->assertSame(1, $fresh->events()->where('event_type', 'cancelled')->count());
        $this->assertDenied(fn () => $this->pay($coordinator, $fresh, ['amount' => '1.00']));

        $paid = $this->record($coordinator, $store);
        $this->pay($coordinator, $paid, ['amount' => '10.00']);
        $this->assertRefused(fn () => app(CancelStoreDebt::class)->execute($coordinator, $paid->fresh(), ['reason' => 'Changed my mind now.']), 'reason');
        $this->assertSame('open', $paid->fresh()->status);
    }

    public function test_the_assistant_and_outsiders_cannot_cancel(): void
    {
        [$store, $coordinator, $assistant] = $this->world();
        $debt = $this->record($coordinator, $store);

        $this->assertDenied(fn () => app(CancelStoreDebt::class)->execute($assistant, $debt, ['reason' => 'Not allowed to do this.']));
        $this->assertSame('open', $debt->fresh()->status);
    }

    public function test_payments_and_events_are_append_only(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->record($coordinator, $store);
        $payment = $this->pay($coordinator, $debt, ['amount' => '100.00'])['payment'];
        $event = $debt->events()->firstOrFail();

        foreach ([
            fn () => $payment->update(['amount' => '1.00']),
            fn () => $payment->delete(),
            fn () => $event->update(['event_type' => 'x']),
            fn () => $event->delete(),
        ] as $change) {
            try {
                $change();
                $this->fail('An append-only record was changed.');
            } catch (LogicException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame('100.00', $payment->fresh()->amount);
    }

    public function test_the_policy_view_rules(): void
    {
        [$store, $coordinator, $assistant] = $this->world();
        $debt = $this->record($coordinator, $store);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);
        $outsider = User::factory()->create(['is_active' => true]);

        foreach ([$coordinator, $assistant, $manager, $viewer] as $who) {
            $this->assertTrue(Gate::forUser($who)->allows('view', $debt));
            $this->assertTrue(Gate::forUser($who)->allows('viewStore', [StoreDebt::class, $store]));
        }

        $this->assertFalse(Gate::forUser($outsider)->allows('view', $debt));
        $this->assertFalse(Gate::forUser($outsider)->allows('viewStore', [StoreDebt::class, $store]));

        // Seeing is not acting: managers, viewers and assistants cannot pay or cancel.
        foreach ([$assistant, $manager, $viewer] as $who) {
            $this->assertFalse(Gate::forUser($who)->allows('recordPayment', $debt));
            $this->assertFalse(Gate::forUser($who)->allows('cancel', $debt));
        }
        $this->assertTrue(Gate::forUser($coordinator)->allows('recordPayment', $debt));
    }

    private function record(User $actor, Store $store, array $override = []): StoreDebt
    {
        return app(RecordStoreDebt::class)->execute($actor, $store, array_merge([
            'creditor_name' => 'Chidi',
            'creditor_phone' => '08031234567',
            'amount' => '1000.00',
        ], $override));
    }

    private function pay(User $actor, StoreDebt $debt, array $override = []): array
    {
        return app(RecordStoreDebtPayment::class)->execute($actor, $debt, array_merge(['amount' => '100.00'], $override));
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

    private function assertRefused(callable $call, string $key, string $label = ''): void
    {
        try {
            $call();
            $this->fail('Expected a validation refusal'.($label ? " for: $label" : '.'));
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors(), $label);
        }
    }

    /** @return array{0: Store, 1: User, 2: User} */
    private function world(): array
    {
        $store = Store::query()->create([
            'name' => 'Debt Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        return [
            $store,
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_COORDINATOR),
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_ASSISTANT),
        ];
    }

    private function enroll(User $user, Store $store, string $role): User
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

    private function userWith(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::factory()->create(['name' => 'Debt Role '.uniqid(), 'slug' => 'debt-role-'.uniqid()]);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }
}
