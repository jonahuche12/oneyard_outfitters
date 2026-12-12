<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreExpenseRecordModalTest extends TestCase
{
    use RefreshDatabase;

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Modal Store '.str()->random(8),
            'code' => strtoupper(fake()->unique()->bothify('MD###??')),
            'is_active' => true,
        ]);
    }

    private function coordinator(Store $store): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now()->subMinute(),
        ]);

        return $user;
    }

    private function openDay(Store $store, User $opener): StoreDailyCashRecord
    {
        return $store->dailyCashRecords()->create([
            'business_date' => \App\Support\Stores\StoreBusinessDay::today(),
            'opening_cash' => '1000.00',
            'opening_bank' => '5000.00',
            'opened_by' => $opener->id,
        ]);
    }

    public function test_an_open_day_shows_the_button_and_the_dialog_closed(): void
    {
        $store = $this->makeStore();
        $user = $this->coordinator($store);
        $this->openDay($store, $user);

        $this->actingAs($user)->get(route('stores.expenses.index', $store))
            ->assertOk()
            ->assertSee('data-expense-record-open', false)
            ->assertSee('id="expense-record-dialog"', false)
            ->assertSee('Record an expense')
            ->assertDontSee('data-reopen-expense-record', false);
    }

    public function test_without_an_open_day_there_is_no_button_or_dialog(): void
    {
        $store = $this->makeStore();
        $user = $this->coordinator($store);

        $this->actingAs($user)->get(route('stores.expenses.index', $store))
            ->assertOk()
            ->assertDontSee('data-expense-record-open', false)
            ->assertDontSee('id="expense-record-dialog"', false);
    }

    public function test_a_failed_save_reopens_the_dialog_with_the_typed_values(): void
    {
        $store = $this->makeStore();
        $user = $this->coordinator($store);
        $this->openDay($store, $user);
        $page = route('stores.expenses.index', $store);

        $this->actingAs($user)
            ->from($page)
            ->followingRedirects()
            ->post(route('stores.expenses.store', $store), [
                'amount' => '1234.00',
                'category' => 'utilities',
                'payment_method' => 'cash',
                'description' => '',
            ])
            ->assertOk()
            ->assertSee('data-reopen-expense-record', false)
            ->assertSee('1234.00');

        $this->assertDatabaseCount('store_expenses', 0);
    }
}
