<?php

namespace Tests\Feature\Stores;

use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StorePoolAllocator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StorePoolAllocatorTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private const DATES = [
        '2026-12-01', '2026-12-02', '2026-12-03',
        '2026-12-04', '2026-12-05', '2026-12-06',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 12:00:00');
        config([
            'stores.timezone' => 'Africa/Lagos',
            'stores.pool_coordinator_weight' => 1.5,
            'stores.pool_coordinator_ceiling' => 0.40,
            'stores.pool_assistant_cap' => 0.90,
        ]);

        $this->store = Store::query()->create(['name' => 'Alloc Store', 'code' => 'ALC01', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function staff(string $role, string $startsAt = '2026-11-30 00:00:00', ?string $endsAt = null, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);

        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        return $user;
    }

    private function sales(User $user, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            StockSale::query()->create([
                'store_id' => $this->store->id,
                'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
                'total_amount' => '1000.00',
                'sold_at' => '2026-12-02 10:00:00',
                'created_by' => $user->id,
            ]);
        }
    }

    private function allocate(string $pool = '1000.00', string $staff = '700.00'): array
    {
        $cycle = [
            'ready' => true,
            'days' => array_map(fn ($d) => ['record_id' => 0, 'business_date' => $d, 'closing_total' => '0.00'], self::DATES),
        ];

        return (new StorePoolAllocator($this->store, $cycle, [
            'pool_amount' => $pool,
            'staff_amount' => $staff,
        ]))->allocate();
    }

    private function share(array $result, User $user): array
    {
        foreach ($result['shares'] as $row) {
            if ($row['user_id'] === $user->id) {
                return $row;
            }
        }

        $this->fail('No share for user '.$user->id);
    }

    public function test_incomplete_cycle_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new StorePoolAllocator($this->store, ['ready' => false], []))->allocate();
    }

    public function test_no_staff_holds_the_pool(): void
    {
        $result = $this->allocate();

        $this->assertSame('held', $result['verdict']);
        $this->assertSame(['no_eligible_staff'], $result['hold_reasons']);
        $this->assertSame([], $result['shares']);
    }

    public function test_sole_coordinator_is_capped_and_excess_goes_to_reserve(): void
    {
        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);

        $result = $this->allocate();

        $this->assertSame('400.00', $this->share($result, $coordinator)['amount']);
        $this->assertTrue($this->share($result, $coordinator)['ceiling_applied']);
        $this->assertSame('300.00', $result['unallocated_to_reserve']);
        $this->assertSame('400.00', $result['total_allocated']);
    }

    public function test_coordinator_and_assistants_split_by_role_weight(): void
    {
        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);
        $a1 = $this->staff(StoreStaff::ROLE_ASSISTANT);
        $a2 = $this->staff(StoreStaff::ROLE_ASSISTANT);

        $result = $this->allocate();

        $this->assertSame('300.00', $this->share($result, $coordinator)['amount']);
        $this->assertSame('200.00', $this->share($result, $a1)['amount']);
        $this->assertSame('200.00', $this->share($result, $a2)['amount']);
        $this->assertSame('700.00', $result['total_allocated']);
        $this->assertSame('0.00', $result['unallocated_to_reserve']);
    }

    public function test_a_busy_assistant_is_capped_below_the_coordinator(): void
    {
        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->staff(StoreStaff::ROLE_ASSISTANT);
        $this->sales($assistant, 10);

        $result = $this->allocate();

        $this->assertTrue($this->share($result, $assistant)['score_capped']);
        $this->assertSame('368.42', $this->share($result, $coordinator)['amount']);
        $this->assertSame('331.58', $this->share($result, $assistant)['amount']);
        $this->assertSame('700.00', $result['total_allocated']);
    }

    public function test_coordinator_ceiling_redistributes_excess_to_assistants(): void
    {
        config(['stores.pool_coordinator_ceiling' => 0.25]);

        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);
        $a1 = $this->staff(StoreStaff::ROLE_ASSISTANT);
        $a2 = $this->staff(StoreStaff::ROLE_ASSISTANT);

        $result = $this->allocate();

        $this->assertSame('250.00', $this->share($result, $coordinator)['amount']);
        $this->assertSame('225.00', $this->share($result, $a1)['amount']);
        $this->assertSame('225.00', $this->share($result, $a2)['amount']);
        $this->assertSame('0.00', $result['unallocated_to_reserve']);
    }

    public function test_mid_cycle_coordinator_change_counts_each_day_at_its_role(): void
    {
        // Lagos dates: first coordinator 1-3 Dec, second 4-6 Dec.
        $first = $this->staff(StoreStaff::ROLE_COORDINATOR, '2026-11-30 00:00:00', '2026-12-03 10:00:00');
        $second = $this->staff(StoreStaff::ROLE_COORDINATOR, '2026-12-04 00:00:00');

        $result = $this->allocate();

        $this->assertSame(3, $this->share($result, $first)['coordinator_days']);
        $this->assertSame(3, $this->share($result, $second)['coordinator_days']);
        $this->assertSame('350.00', $this->share($result, $first)['amount']);
        $this->assertSame('350.00', $this->share($result, $second)['amount']);
    }

    public function test_staff_whose_assignment_ended_before_the_cycle_are_not_eligible(): void
    {
        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);
        $this->staff(StoreStaff::ROLE_ASSISTANT, '2026-10-01 00:00:00', '2026-11-20 00:00:00');

        $result = $this->allocate();

        $this->assertCount(1, $result['shares']);
        $this->assertSame($coordinator->id, $result['shares'][0]['user_id']);
    }

    public function test_remainder_cents_go_to_the_lowest_user_id_and_sum_exactly(): void
    {
        $a1 = $this->staff(StoreStaff::ROLE_ASSISTANT);
        $a2 = $this->staff(StoreStaff::ROLE_ASSISTANT);
        $a3 = $this->staff(StoreStaff::ROLE_ASSISTANT);

        $result = $this->allocate();

        $this->assertSame('233.34', $this->share($result, $a1)['amount']);
        $this->assertSame('233.33', $this->share($result, $a2)['amount']);
        $this->assertSame('233.33', $this->share($result, $a3)['amount']);
        $this->assertSame('700.00', $result['total_allocated']);
    }

    public function test_inactive_staff_are_flagged(): void
    {
        $this->staff(StoreStaff::ROLE_COORDINATOR);
        $gone = $this->staff(StoreStaff::ROLE_ASSISTANT, '2026-11-30 00:00:00', null, false);

        $result = $this->allocate();

        $this->assertFalse($this->share($result, $gone)['is_active']);
    }

    public function test_activity_outside_assigned_days_is_not_counted(): void
    {
        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);
        $late = $this->staff(StoreStaff::ROLE_ASSISTANT, '2026-12-05 00:00:00');
        $this->sales($late, 5); // sold on 2 Dec, before the assistant started

        $result = $this->allocate();

        $this->assertSame(0, $this->share($result, $late)['activity_count']);
        $this->assertSame(2, $this->share($result, $late)['assistant_days']);
        $this->assertSame(6, $this->share($result, $coordinator)['coordinator_days']);
    }
}
