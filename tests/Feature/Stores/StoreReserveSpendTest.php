<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\ReverseStoreReserveSpend;
use App\Actions\Stores\SpendStoreReserve;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreReserveEntry;
use App\Models\StoreStaff;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class StoreReserveSpendTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->store = $this->makeStore();
        $this->credit($this->store, '500.00');
    }

    private function makeStore(bool $active = true): Store
    {
        return Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => $active,
        ]);
    }

    private function credit(Store $store, string $amount): void
    {
        StoreReserveEntry::query()->create([
            'store_id' => $store->id,
            'type' => StoreReserveEntry::TYPE_POOL_RESERVE,
            'amount' => $amount,
        ]);
    }

    private function userWithRole(string $slug, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail()->id);

        return $user;
    }

    private function spend(string $amount, string $reason = 'Rent for the shop', ?User $actor = null, ?Store $store = null)
    {
        return (new SpendStoreReserve())->execute(
            $store ?? $this->store,
            $amount,
            $reason,
            $actor ?? $this->userWithRole('finance'),
        );
    }

    public function test_finance_spend_writes_one_negative_entry(): void
    {
        $actor = $this->userWithRole('finance');
        $entry = $this->spend('120.50', 'Rent for the shop', $actor);

        $this->assertSame(StoreReserveEntry::TYPE_SPEND, $entry->type);
        $this->assertSame('-120.50', (string) $entry->amount);
        $this->assertSame($actor->id, $entry->created_by);
        $this->assertNull($entry->store_pool_id);
        $this->assertSame('379.50', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_admin_may_spend(): void
    {
        $this->spend('10.00', 'Cleaning supplies', $this->userWithRole('admin'));

        $this->assertSame('490.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_spending_the_exact_balance_is_allowed(): void
    {
        $this->spend('500.00');

        $this->assertSame('0.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_overdraft_is_refused_and_writes_nothing(): void
    {
        try {
            $this->spend('500.01');
            $this->fail('Expected a validation error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        $this->assertSame(1, StoreReserveEntry::query()->count());
    }

    public function test_invalid_amounts_are_refused(): void
    {
        foreach (['0', '0.00', '-5', '1.234', 'abc', ''] as $amount) {
            try {
                $this->spend($amount);
                $this->fail("Amount '{$amount}' should be refused.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('amount', $e->errors());
            }
        }

        $this->assertSame(1, StoreReserveEntry::query()->count());
    }

    public function test_short_or_blank_reason_is_refused(): void
    {
        foreach (['', 'too short', '   '] as $reason) {
            try {
                $this->spend('10.00', $reason);
                $this->fail('Reason should be refused.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('reason', $e->errors());
            }
        }
    }

    public function test_actor_without_permission_or_inactive_is_refused(): void
    {
        foreach ([$this->userWithRole('sales'), $this->userWithRole('finance', false)] as $actor) {
            try {
                $this->spend('10.00', 'Rent for the shop', $actor);
                $this->fail('Expected an authorization error.');
            } catch (AuthorizationException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(1, StoreReserveEntry::query()->count());
    }

    public function test_inactive_store_is_refused(): void
    {
        $store = $this->makeStore(false);
        $this->credit($store, '100.00');

        $this->expectException(ValidationException::class);
        $this->spend('10.00', 'Rent for the shop', null, $store);
    }

    public function test_store_staff_cannot_spend_their_own_reserve(): void
    {
        $actor = $this->userWithRole('finance');
        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $actor->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now()->subDay(),
        ]);

        $this->expectException(ValidationException::class);
        $this->spend('10.00', 'Rent for the shop', $actor);
    }

    public function test_reversal_restores_the_balance_and_links_the_spend(): void
    {
        $spend = $this->spend('120.00');
        $reversal = (new ReverseStoreReserveSpend())->execute($spend, 'Entered in error', $this->userWithRole('admin'));

        $this->assertSame(StoreReserveEntry::TYPE_REVERSAL, $reversal->type);
        $this->assertSame('120.00', (string) $reversal->amount);
        $this->assertSame($spend->id, $reversal->reverses_entry_id);
        $this->assertSame('500.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_a_spend_can_only_be_reversed_once(): void
    {
        $spend = $this->spend('120.00');
        $actor = $this->userWithRole('finance');
        (new ReverseStoreReserveSpend())->execute($spend, 'Entered in error', $actor);

        try {
            (new ReverseStoreReserveSpend())->execute($spend, 'Trying again now', $actor);
            $this->fail('Second reversal should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('entry', $e->errors());
        }

        $this->assertSame('500.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_only_spends_are_reversible(): void
    {
        $credit = StoreReserveEntry::query()->where('store_id', $this->store->id)->firstOrFail();

        $this->expectException(ValidationException::class);
        (new ReverseStoreReserveSpend())->execute($credit, 'Not a spend entry', $this->userWithRole('finance'));
    }

    public function test_reversal_is_allowed_on_an_inactive_store(): void
    {
        $spend = $this->spend('50.00');
        $this->store->forceFill(['is_active' => false])->save();

        (new ReverseStoreReserveSpend())->execute($spend, 'Entered in error', $this->userWithRole('finance'));

        $this->assertSame('500.00', StoreReserveEntry::exactBalanceFor($this->store->id));
    }

    public function test_reversal_needs_permission_and_a_valid_reason(): void
    {
        $spend = $this->spend('50.00');

        try {
            (new ReverseStoreReserveSpend())->execute($spend, 'Entered in error', $this->userWithRole('sales'));
            $this->fail('Expected an authorization error.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->expectException(ValidationException::class);
        (new ReverseStoreReserveSpend())->execute($spend, 'short', $this->userWithRole('finance'));
    }

    public function test_entries_are_append_only(): void
    {
        $entry = $this->spend('10.00');

        try {
            $entry->update(['reason' => 'Edited afterwards']);
            $this->fail('Update should throw.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $entry->delete();
    }
}
