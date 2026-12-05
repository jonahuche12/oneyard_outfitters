<?php

namespace App\Console\Commands;

use App\Support\Arbitrage\ArbitrageCycleHistory;
use App\Support\Arbitrage\ArbitrageDebts;
use App\Support\Arbitrage\ArbitragePoolRules;
use App\Support\Arbitrage\ArbitrageProfitAggregator;
use App\Support\Arbitrage\StoreNetProfit;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SimulateArbitrageReturns extends Command
{
    protected $signature = 'arbitrage:simulate
        {--principal= : Total partner principal to assume, in naira}
        {--from= : First business date to include (Y-m-d)}
        {--rate= : Profit share, for example 0.15 (default from config)}
        {--cap= : Annual return cap, for example 0.15 (default from config)}
        {--cycles=0 : Show only the last N cycles (0 = all)}';

    protected $description = 'Read-only: replay closed business days under the revised arbitrage rules.';

    public function handle(): int
    {
        $principal = (string) $this->option('principal');

        if (! preg_match('/^\d{1,13}(\.\d{1,2})?$/', $principal) || bccomp($principal, '0', 2) <= 0) {
            $this->error('Give the total partner principal in naira, for example --principal=5000000.');

            return self::FAILURE;
        }

        $from = $this->option('from') ?: null;

        if ($from !== null) {
            $parsed = Carbon::hasFormat((string) $from, 'Y-m-d') ? Carbon::createFromFormat('Y-m-d', (string) $from) : null;

            if (! $parsed || $parsed->format('Y-m-d') !== $from) {
                $this->error('--from must be a date like 2026-12-01.');

                return self::FAILURE;
            }
        }

        $rate = $this->fraction('rate', ArbitragePoolRules::rate());
        $cap = $this->fraction('cap', ArbitragePoolRules::annualCap());

        if ($rate === null || $cap === null) {
            $this->error('--rate and --cap must be fractions between 0 and 1, for example 0.15.');

            return self::FAILURE;
        }

        $last = (int) $this->option('cycles');

        if ($last < 0) {
            $this->error('--cycles cannot be negative.');

            return self::FAILURE;
        }

        $cycles = ArbitrageCycleHistory::complete($from);

        if ($last > 0) {
            $cycles = array_slice($cycles, -$last);
        }

        $this->line('Principal assumed: NGN '.number_format((float) $principal, 2));
        $this->line('Rules: '.$this->percent($rate).' of profit after overdue debts, capped at '.$this->percent($cap).' a year on principal.');

        if ($cycles === []) {
            $this->warn('No complete cycle of '.max(1, (int) config('arbitrage.cycle_days', 6)).' business days yet.');

            return self::SUCCESS;
        }

        $this->line('Cycles replayed: '.count($cycles));
        $this->newLine();

        $rows = [];
        $totalPool = '0.00';
        $totalRaw = '0.00';
        $totalExcess = '0.00';
        $totalProfit = '0.00';
        $totalDays = 0;

        foreach ($cycles as $cycle) {
            $profit = (new ArbitrageProfitAggregator([
                'ready' => true,
                'cycle_number' => $cycle['cycle_number'],
                'from' => $cycle['from'],
                'to' => $cycle['to'],
                'days' => $cycle['days'],
                'unclosed_in_span' => [],
            ]))->calculate();

            $debts = ArbitrageDebts::asAt($cycle['to']);
            $elapsed = ArbitragePoolRules::elapsedDays($cycle['previous_end'], $cycle['from'], $cycle['to']);

            $result = ArbitragePoolRules::calculate(
                $profit['total_net_profit'],
                $debts['overdue'],
                $principal,
                $elapsed,
                $rate,
                $cap
            );

            $totalPool = bcadd($totalPool, $result['pool'], 2);
            $totalRaw = bcadd($totalRaw, $result['raw_pool'], 2);
            $totalExcess = bcadd($totalExcess, $result['excess'], 2);
            $totalProfit = bcadd($totalProfit, $profit['total_net_profit'], 2);
            $totalDays += $elapsed;

            $rows[] = [
                '#'.$cycle['cycle_number'],
                $cycle['from'].' to '.$cycle['to'],
                $elapsed,
                number_format((float) $result['net_profit'], 2),
                number_format((float) $result['overdue_debts'], 2),
                number_format((float) $result['raw_pool'], 2),
                number_format((float) $result['return_cap'], 2),
                number_format((float) $result['pool'], 2),
                number_format((float) $result['excess'], 2),
                $result['binding'],
                $result['annualised_return_percent'] === null ? '-' : $result['annualised_return_percent'].'%',
            ];
        }

        $this->table(
            ['Cycle', 'Period', 'Days', 'Net profit', 'Overdue debts', 'Pool before cap', 'Return cap', 'Pool payable', 'Excess', 'Limit', 'Annualised'],
            $rows
        );

        $effective = StoreNetProfit::round(
            bcdiv(bcmul($totalPool, '36500', 6), bcmul($principal, (string) $totalDays, 6), 6),
            2
        );
        $uncapped = StoreNetProfit::round(
            bcdiv(bcmul($totalRaw, '36500', 6), bcmul($principal, (string) $totalDays, 6), 6),
            2
        );

        $this->newLine();
        $this->line('Calendar days covered: '.$totalDays);
        $this->line('Total net profit: NGN '.number_format((float) $totalProfit, 2));
        $this->line('Total pool payable: NGN '.number_format((float) $totalPool, 2));
        $this->line('Kept by the company because of the cap: NGN '.number_format((float) $totalExcess, 2));
        $this->line('Effective yearly return on this principal: '.$effective.'% (without the cap: '.$uncapped.'%)');
        $this->newLine();

        foreach (['12', '15'] as $target) {
            $this->line('Yearly net profit needed for a '.$target.'% return at a '.$this->percent($rate).' share: NGN '
                .number_format((float) ArbitragePoolRules::profitNeededForTarget($principal, $target, $rate), 2));
        }

        $this->newLine();
        $this->line('Notes: overdue debts are measured at each cycle end from due dates and payment dates (debts with no due date are never overdue).');
        $this->line('Unsold stock is not profit and is not part of this calculation. Nothing was written.');

        return self::SUCCESS;
    }

    private function fraction(string $name, string $default): ?string
    {
        $value = $this->option($name);

        if ($value === null || $value === '') {
            return $default;
        }

        if (! preg_match('/^(0(\.\d{1,4})?|1(\.0{1,4})?)$/', (string) $value) || bccomp((string) $value, '0', 4) <= 0) {
            return null;
        }

        return number_format((float) $value, 4, '.', '');
    }

    private function percent(string $fraction): string
    {
        return rtrim(rtrim(number_format((float) $fraction * 100, 2, '.', ''), '0'), '.').'%';
    }
}
