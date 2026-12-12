<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreShowDialogsTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $store = Store::query()->create([
            'name' => 'Dialog Store '.str()->random(8),
            'code' => strtoupper(fake()->unique()->bothify('DL###??')),
            'is_active' => true,
        ]);
        $user = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now()->subMinute(),
        ]);

        return [$store, $user, route('stores.show', $store)];
    }

    private function day(Store $store, User $user, string $date): StoreDailyCashRecord
    {
        return $store->dailyCashRecords()->create([
            'business_date' => $date, 'opening_cash' => '1000.00',
            'opening_bank' => '5000.00', 'opened_by' => $user->id,
        ]);
    }

    public function test_the_open_day_form_is_a_closed_dialog_until_clicked(): void
    {
        [, $user, $page] = $this->world();

        $this->actingAs($user)->get($page)->assertOk()
            ->assertSee('data-open-dialog="store-open-day-dialog"', false)
            ->assertSee('id="store-open-day-dialog"', false)
            ->assertDontSee('data-reopen', false);
    }

    public function test_a_failed_opening_reopens_its_dialog(): void
    {
        [$store, $user, $page] = $this->world();

        $this->actingAs($user)->from($page)->followingRedirects()
            ->post(route('stores.daily-cash.open', $store), ['opening_cash' => 'abc', 'opening_bank' => '10'])
            ->assertOk()
            ->assertSee('data-reopen', false);
    }

    public function test_an_open_day_shows_the_close_dialog_button(): void
    {
        [$store, $user, $page] = $this->world();
        $this->day($store, $user, \App\Support\Stores\StoreBusinessDay::today());

        $this->actingAs($user)->get($page)->assertOk()
            ->assertSee('data-open-dialog="store-close-day-dialog"', false)
            ->assertSee('id="store-close-day-dialog"', false)
            ->assertSee('Close business day');
    }

    public function test_an_earlier_unclosed_day_uses_one_shared_dialog(): void
    {
        [$store, $user, $page] = $this->world();
        $record = $this->day($store, $user, today()->subDays(2)->toDateString());

        $this->actingAs($user)->get($page)->assertOk()
            ->assertSee('Earlier days not closed')
            ->assertSee('data-late-close-open', false)
            ->assertSee('id="late-close-dialog"', false)
            ->assertSee(route('stores.daily-cash.close-past', [$store, $record]), false);
    }

    public function test_a_failed_late_close_reopens_the_shared_dialog(): void
    {
        [$store, $user, $page] = $this->world();
        $record = $this->day($store, $user, today()->subDays(2)->toDateString());

        $this->actingAs($user)->from($page)->followingRedirects()
            ->post(route('stores.daily-cash.close-past', [$store, $record]), [
                '_record' => $record->id, 'closing_cash' => 'abc', 'closing_bank' => '10', 'reason' => 'x',
            ])
            ->assertOk()
            ->assertSee('data-reopen', false);
    }
}
