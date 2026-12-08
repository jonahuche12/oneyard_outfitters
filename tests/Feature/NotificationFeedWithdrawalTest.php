<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StaffPayoutAccount;
use App\Models\StaffWithdrawal;
use App\Models\User;
use App\Support\Notifications\NotificationFeed;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationFeedWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function item(User $u): ?array
    {
        return collect(NotificationFeed::forUser($u->fresh()))->firstWhere('key', 'withdrawals-waiting');
    }

    private function withRole(string $slug): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $u;
    }

    private function withdrawal(User $owner, string $status): StaffWithdrawal
    {
        $account = StaffPayoutAccount::query()->create([
            'user_id' => $owner->id, 'bank_name' => 'Guaranty Trust Bank', 'bank_code' => '058',
            'account_name' => 'Ada Obi', 'account_number' => '0123456789', 'last_four' => '6789',
            'is_active' => true, 'usable_from' => now()->subDay(),
        ]);

        return StaffWithdrawal::query()->create([
            'user_id' => $owner->id, 'amount' => '2500.00', 'status' => $status,
            'payout_account_id' => $account->id, 'bank_name' => $account->bank_name,
            'account_name' => $account->account_name, 'account_last_four' => $account->last_four,
            'requested_at' => now(),
        ]);
    }

    public function test_admin_super_admin_and_finance_see_waiting_withdrawals(): void
    {
        $this->withdrawal(User::factory()->create(['is_active' => true]), 'requested');

        foreach (['admin', 'super-admin', 'finance'] as $slug) {
            $item = $this->item($this->withRole($slug));

            $this->assertNotNull($item, $slug);
            $this->assertSame(route('earnings.withdrawals.index', [], false), $item['url']);
        }
    }

    public function test_requested_and_approved_are_counted_separately(): void
    {
        $this->withdrawal(User::factory()->create(['is_active' => true]), 'requested');
        $this->withdrawal(User::factory()->create(['is_active' => true]), 'requested');
        $this->withdrawal(User::factory()->create(['is_active' => true]), 'approved');

        $item = $this->item($this->withRole('finance'));

        $this->assertStringContainsString('2 to approve', $item['text']);
        $this->assertStringContainsString('1 to pay', $item['text']);
    }

    public function test_finished_withdrawals_are_not_counted(): void
    {
        foreach (['paid', 'rejected', 'cancelled'] as $status) {
            $this->withdrawal(User::factory()->create(['is_active' => true]), $status);
        }

        $this->assertNull($this->item($this->withRole('finance')));
    }

    public function test_a_manager_is_not_reminded_about_their_own_withdrawal(): void
    {
        $finance = $this->withRole('finance');
        $this->withdrawal($finance, 'requested');
        $this->assertNull($this->item($finance));

        $this->withdrawal(User::factory()->create(['is_active' => true]), 'requested');
        $this->assertNotNull($this->item($finance));
    }

    public function test_users_without_the_permission_see_nothing(): void
    {
        $this->withdrawal(User::factory()->create(['is_active' => true]), 'requested');

        $this->assertNull($this->item($this->withRole('sales')));
        $this->assertNull($this->item(User::factory()->create(['is_active' => true])));
    }

    public function test_an_inactive_manager_gets_nothing(): void
    {
        $this->withdrawal(User::factory()->create(['is_active' => true]), 'requested');
        $finance = $this->withRole('finance');
        $finance->forceFill(['is_active' => false])->save();

        $this->assertSame([], NotificationFeed::forUser($finance->fresh()));
    }
}
