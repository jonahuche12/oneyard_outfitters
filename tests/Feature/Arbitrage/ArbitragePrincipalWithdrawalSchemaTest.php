<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitragePrincipalEntry;
use App\Models\ArbitragePrincipalWithdrawal;
use App\Models\StaffWalletEntry;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArbitragePrincipalWithdrawalSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function make(User $user, array $extra = []): ArbitragePrincipalWithdrawal
    {
        $today = StoreBusinessDay::today();

        return ArbitragePrincipalWithdrawal::query()->create(array_merge([
            'user_id' => $user->id,
            'amount' => '5000.00',
            'status' => ArbitragePrincipalWithdrawal::STATUS_REQUESTED,
            'is_open_slot' => 1,
            'requested_on' => $today,
            'matures_on' => Carbon::parse($today)->addDays(30)->toDateString(),
        ], $extra));
    }

    public function test_the_table_and_key_columns_exist(): void
    {
        $this->assertTrue(Schema::hasTable('arbitrage_principal_withdrawals'));
        $this->assertTrue(Schema::hasColumns('arbitrage_principal_withdrawals', [
            'user_id', 'amount', 'status', 'is_open_slot', 'requested_on', 'matures_on',
            'released_by', 'released_at', 'release_reference', 'principal_entry_id',
            'wallet_entry_id', 'cancelled_by', 'cancelled_at', 'cancel_reason',
        ]));
    }

    public function test_the_new_types_fit_their_columns(): void
    {
        $this->assertSame('release', ArbitragePrincipalEntry::TYPE_RELEASE);
        $this->assertSame('principal_release', StaffWalletEntry::TYPE_PRINCIPAL_RELEASE);
        $this->assertLessThanOrEqual(20, strlen(StaffWalletEntry::TYPE_PRINCIPAL_RELEASE));
    }

    public function test_a_partner_has_at_most_one_open_request(): void
    {
        $user = User::factory()->create();
        $this->make($user);

        $this->expectException(QueryException::class);
        $this->make($user);
    }

    public function test_closed_requests_do_not_block_a_new_one(): void
    {
        $user = User::factory()->create();
        $this->make($user, ['status' => 'cancelled', 'is_open_slot' => null]);
        $this->make($user, ['status' => 'released', 'is_open_slot' => null]);
        $this->make($user);

        $this->assertSame(3, ArbitragePrincipalWithdrawal::query()->where('user_id', $user->id)->count());
    }

    public function test_different_partners_can_each_have_an_open_request(): void
    {
        $this->make(User::factory()->create());
        $this->make(User::factory()->create());

        $this->assertSame(2, ArbitragePrincipalWithdrawal::query()->count());
    }

    public function test_days_remaining_counts_lagos_days_and_stops_at_zero(): void
    {
        $user = User::factory()->create();
        $today = Carbon::parse(StoreBusinessDay::today());

        $future = $this->make($user, ['matures_on' => $today->copy()->addDays(10)->toDateString()]);
        $this->assertSame(10, $future->daysRemaining());
        $this->assertFalse($future->isMature());

        $due = $this->make(User::factory()->create(), ['matures_on' => $today->toDateString()]);
        $this->assertSame(0, $due->daysRemaining());
        $this->assertTrue($due->isMature());

        $past = $this->make(User::factory()->create(), ['matures_on' => $today->copy()->subDays(3)->toDateString()]);
        $this->assertSame(0, $past->daysRemaining());
    }

    public function test_config_defaults(): void
    {
        $this->assertSame(30, config('arbitrage.principal_notice_days'));
        $this->assertSame(1000.0, config('arbitrage.principal_withdraw_minimum'));
    }
}
