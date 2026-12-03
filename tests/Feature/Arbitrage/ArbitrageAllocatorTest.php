<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitragePrincipalEntry;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageAllocator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class ArbitrageAllocatorTest extends TestCase
{
    use RefreshDatabase;

    private function partner(string $principal, string $effectiveAfter = '2026-01-01', bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);

        $this->principal($user, $principal, $effectiveAfter);

        return $user;
    }

    private function principal(User $user, string $amount, string $effectiveAfter = '2026-01-01'): void
    {
        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => $amount,
            'effective_after' => $effectiveAfter,
        ]);
    }

    private function allocate(string $pool, string $from = '2026-01-05'): array
    {
        return (new ArbitrageAllocator(['from' => $from, 'pool_amount' => $pool]))->allocate();
    }

    private function share(array $allocation, User $user): ?array
    {
        return collect($allocation['shares'])->firstWhere('user_id', $user->id);
    }

    public function test_the_pool_is_split_in_proportion_to_principal(): void
    {
        $a = $this->partner('30000.00');
        $b = $this->partner('10000.00');

        $result = $this->allocate('20.00');

        $this->assertSame('40000.00', $result['total_principal']);
        $this->assertSame('15.00', $this->share($result, $a)['amount']);
        $this->assertSame('5.00', $this->share($result, $b)['amount']);
        $this->assertSame('20.00', $result['distributed']);
        $this->assertSame('0.00', $result['remainder']);
    }

    public function test_cent_dust_goes_to_the_remainder_never_to_a_partner(): void
    {
        $a = $this->partner('1000.00');
        $b = $this->partner('1000.00');
        $c = $this->partner('1000.00');

        $result = $this->allocate('100.00');

        foreach ([$a, $b, $c] as $partner) {
            $this->assertSame('33.33', $this->share($result, $partner)['amount']);
        }

        $this->assertSame('99.99', $result['distributed']);
        $this->assertSame('0.01', $result['remainder']);
    }

    public function test_distributed_plus_remainder_always_equals_the_pool(): void
    {
        $this->partner('1234.56');
        $this->partner('789.01');
        $this->partner('55.55');

        foreach (['0.00', '0.01', '17.77', '333.33', '99999.99'] as $pool) {
            $result = $this->allocate($pool);

            $this->assertSame($pool, bcadd($result['distributed'], $result['remainder'], 2));
        }
    }

    public function test_no_principal_means_the_whole_pool_is_the_remainder(): void
    {
        $result = $this->allocate('20.00');

        $this->assertSame([], $result['shares']);
        $this->assertSame('0.00', $result['total_principal']);
        $this->assertSame('0.00', $result['distributed']);
        $this->assertSame('20.00', $result['remainder']);
    }

    public function test_a_zero_pool_gives_every_partner_a_zero_share(): void
    {
        $a = $this->partner('500.00');

        $result = $this->allocate('0.00');

        $this->assertSame('0.00', $this->share($result, $a)['amount']);
        $this->assertSame('0.00', $result['remainder']);
    }

    public function test_principal_counts_only_when_effective_after_is_before_the_cycle_start(): void
    {
        $early = $this->partner('1000.00', '2026-01-04');
        $sameDay = $this->partner('1000.00', '2026-01-05');
        $during = $this->partner('1000.00', '2026-01-07');

        $result = $this->allocate('10.00', '2026-01-05');

        $this->assertNotNull($this->share($result, $early));
        $this->assertNull($this->share($result, $sameDay));
        $this->assertNull($this->share($result, $during));
        $this->assertSame('10.00', $this->share($result, $early)['amount']);
    }

    public function test_a_partner_with_no_net_principal_is_left_out(): void
    {
        $gone = $this->partner('100.00');
        $this->principal($gone, '-100.00');
        $stays = $this->partner('100.00');

        $result = $this->allocate('10.00');

        $this->assertNull($this->share($result, $gone));
        $this->assertSame('10.00', $this->share($result, $stays)['amount']);
    }

    public function test_several_entries_add_up_per_partner(): void
    {
        $a = $this->partner('1000.00');
        $this->principal($a, '500.00', '2026-01-02');
        $b = $this->partner('1500.00');

        $result = $this->allocate('10.00');

        $this->assertSame('1500.00', $this->share($result, $a)['principal']);
        $this->assertSame('5.00', $this->share($result, $a)['amount']);
        $this->assertSame('5.00', $this->share($result, $b)['amount']);
    }

    public function test_inactive_partners_are_included_and_flagged(): void
    {
        $inactive = $this->partner('1000.00', '2026-01-01', false);

        $share = $this->share($this->allocate('10.00'), $inactive);

        $this->assertFalse($share['is_active']);
        $this->assertSame('10.00', $share['amount']);
    }

    public function test_shares_are_listed_by_user_id_and_the_calculation_is_repeatable_and_writes_nothing(): void
    {
        $this->partner('10.00');
        $this->partner('20.00');

        $first = $this->allocate('3.00');
        $second = $this->allocate('3.00');

        $this->assertSame($first, $second);
        $this->assertSame(
            collect($first['shares'])->pluck('user_id')->sort()->values()->all(),
            collect($first['shares'])->pluck('user_id')->all()
        );
        $this->assertSame(0, DB::table('arbitrage_pool_shares')->count());
        $this->assertSame(0, DB::table('staff_wallet_entries')->count());
    }

    public function test_an_incomplete_calculation_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ArbitrageAllocator(['from' => '2026-01-05']);
    }
}
