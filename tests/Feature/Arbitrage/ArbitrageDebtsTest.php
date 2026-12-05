<?php

namespace Tests\Feature\Arbitrage;

use App\Models\User;
use App\Support\Arbitrage\ArbitrageDebts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArbitrageDebtsTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;
    private int $storeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userId = User::factory()->create()->id;
        $this->storeId = DB::table('stores')->insertGetId([
            'name' => 'Debt Store',
            'code' => 'DEBT01',
            'type' => 'store',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Insert a row, filling any other required column with a harmless value. */
    private function insert(string $table, array $values): int
    {
        foreach (Schema::getColumns($table) as $col) {
            $name = $col['name'];

            if (array_key_exists($name, $values) || $col['auto_increment']) {
                continue;
            }

            if (in_array($name, ['created_at', 'updated_at'], true)) {
                $values[$name] = now()->toDateTimeString();
                continue;
            }

            if ($col['nullable'] || $col['default'] !== null) {
                continue;
            }

            $type = strtolower($col['type_name']);
            $values[$name] = match (true) {
                str_ends_with($name, '_by') => $this->userId,
                str_contains($type, 'bool') || str_contains($type, 'tinyint') => 0,
                str_contains($type, 'int') || str_contains($type, 'decimal')
                    || str_contains($type, 'float') || str_contains($type, 'double') => 0,
                $type === 'date' => '2026-01-01',
                str_contains($type, 'time') => now()->toDateTimeString(),
                str_contains($type, 'json') => '{}',
                default => 'x',
            };
        }

        return (int) DB::table($table)->insertGetId($values);
    }

    private function debt(string $amount, ?string $due, string $createdAt = '2026-01-01 08:00:00', string $status = 'open'): int
    {
        return $this->insert('store_debts', [
            'store_id' => $this->storeId,
            'amount' => $amount,
            'due_date' => $due,
            'status' => $status,
            'created_by' => $this->userId,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function payment(int $debtId, string $amount, string $paidAt): void
    {
        $this->insert('store_debt_payments', [
            'store_debt_id' => $debtId,
            'store_id' => $this->storeId,
            'amount' => $amount,
            'recorded_by' => $this->userId,
            'paid_at' => $paidAt,
        ]);
    }

    public function test_no_debts_means_nothing_owed(): void
    {
        $result = ArbitrageDebts::asAt('2026-01-10');

        $this->assertSame('0.00', $result['outstanding']);
        $this->assertSame('0.00', $result['overdue']);
        $this->assertSame(0, $result['open_count']);
    }

    public function test_only_debts_past_their_due_date_are_overdue_and_undated_ones_never_are(): void
    {
        $this->debt('1000.00', '2026-01-05');
        $this->debt('2000.00', '2026-01-10');
        $this->debt('3000.00', '2026-02-01');
        $this->debt('4000.00', null);

        $result = ArbitrageDebts::asAt('2026-01-10');

        $this->assertSame('10000.00', $result['outstanding']);
        $this->assertSame('1000.00', $result['overdue']);
        $this->assertSame(4, $result['open_count']);
        $this->assertSame(1, $result['overdue_count']);
    }

    public function test_payments_reduce_what_is_owed_only_up_to_the_end_of_the_lagos_day(): void
    {
        $debt = $this->debt('1000.00', '2026-01-05');

        // 22:00 UTC on the 10th is 23:00 in Lagos: still the 10th.
        $this->payment($debt, '300.00', '2026-01-10 22:00:00');
        // 23:30 UTC on the 10th is 00:30 on the 11th in Lagos: not yet.
        $this->payment($debt, '200.00', '2026-01-10 23:30:00');

        $result = ArbitrageDebts::asAt('2026-01-10');

        $this->assertSame('700.00', $result['outstanding']);
        $this->assertSame('700.00', $result['overdue']);

        $later = ArbitrageDebts::asAt('2026-01-11');

        $this->assertSame('500.00', $later['outstanding']);
    }

    public function test_a_fully_paid_debt_no_longer_counts(): void
    {
        $debt = $this->debt('1000.00', '2026-01-05');
        $this->payment($debt, '1000.00', '2026-01-08 10:00:00');

        $this->assertSame('0.00', ArbitrageDebts::asAt('2026-01-10')['outstanding']);
        $this->assertSame('1000.00', ArbitrageDebts::asAt('2026-01-07')['outstanding']);
    }

    public function test_cancelled_debts_and_debts_recorded_later_are_ignored(): void
    {
        $this->debt('1000.00', '2026-01-05', '2026-01-01 08:00:00', 'cancelled');
        $this->debt('2000.00', '2026-01-05', '2026-01-20 08:00:00');

        $result = ArbitrageDebts::asAt('2026-01-10');

        $this->assertSame('0.00', $result['outstanding']);
        $this->assertSame('0.00', $result['overdue']);
    }
}
