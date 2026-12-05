<?php

namespace App\Console\Commands;

use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Store;
use App\Support\Arbitrage\ArbitrageCycleBuilder;
use App\Support\Arbitrage\ArbitrageCyclePlan;
use App\Support\Arbitrage\ArbitrageRulesVersion;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class DiagnoseArbitragePool extends Command
{
    protected $signature = 'arbitrage:diagnose {--rows=40 : How many business-day rows to list}';

    protected $description = 'Read-only: explain why the next arbitrage cycle is or is not ready, and why its pool is what it is.';

    public function handle(): int
    {
        $size = max(1, (int) config('arbitrage.cycle_days', 6));
        $cutover = config('arbitrage.cutover_date') ? substr((string) config('arbitrage.cutover_date'), 0, 10) : null;
        $effective = ArbitrageRulesVersion::effectiveDate();
        $limit = max(1, (int) $this->option('rows'));

        $this->info('Settings');
        $this->line('  Business days per cycle: '.$size.' (ARBITRAGE_CYCLE_DAYS)');
        $this->line('  Cut-over date: '.($cutover ?? 'none (all days count)'));
        $this->line('  Revised rules start: '.($effective ?? 'not set (the original 5% rule applies)'));
        $this->line('  Today (Lagos): '.StoreBusinessDay::today());
        $this->line('  Config cached: '.(app()->configurationIsCached()
            ? 'YES - .env changes are ignored until you run php artisan config:clear'
            : 'no'));

        $this->newLine();
        $this->info('Business days (a day counts only when at least one store closed its daily cash record)');
        $waiting = $this->businessDays($cutover, $limit);

        $saved = DB::table('arbitrage_cycles')->count();
        $lastEnd = DB::table('arbitrage_cycles')->max('end_date');

        $this->newLine();
        $this->info('Finished cycles');
        $this->line('  '.$saved.' finished'.($lastEnd ? ', the last one ended '.substr((string) $lastEnd, 0, 10) : '').'.');

        $cycle = (new ArbitrageCycleBuilder())->next();

        $this->newLine();
        $this->info('Next cycle (#'.$cycle['cycle_number'].')');
        $this->line('  Ready: '.($cycle['ready'] ? 'yes' : 'no').' ('.count($cycle['days']).' of '.$size.' closed business days waiting)');

        if ($cycle['days'] !== []) {
            $this->line('  Days: '.implode(', ', $cycle['days']));
        }

        $names = Store::query()
            ->whereIn('id', array_column($cycle['unclosed_in_span'], 'store_id'))
            ->pluck('name', 'id');

        foreach ($cycle['unclosed_in_span'] as $open) {
            $this->line('  Still open: '.($names[$open['store_id']] ?? 'Store #'.$open['store_id']).' on '.$open['business_date']);
        }

        $entries = $this->principal($cycle);

        $verdicts = [];

        if ($waiting === 0) {
            $verdicts[] = 'No closed business day is waiting. A day counts only when at least one store has closed its daily cash record. Remittances do not create business days.';
        } elseif (! $cycle['ready']) {
            $verdicts[] = 'Only '.$waiting.' of the '.$size.' closed business days needed are waiting, so no cycle is ready. Close more store days, or lower ARBITRAGE_CYCLE_DAYS while testing.';
        }

        if (intdiv($waiting, $size) > 1) {
            $verdicts[] = intdiv($waiting, $size).' complete cycles are queued. They are finalized oldest first, and the screen shows only the next one.';
        }

        if ($cycle['ready']) {
            try {
                $plan = ArbitrageCyclePlan::build($cycle);
                $this->calculation($plan);
                array_push($verdicts, ...$this->readyVerdicts($plan, $cycle, $entries, $names));
            } catch (Throwable $e) {
                $verdicts[] = 'The calculation failed: '.$e->getMessage();
            }
        }

        $this->newLine();
        $this->info('What this means');

        foreach ($verdicts as $verdict) {
            $this->line('  - '.$verdict);
        }

        $this->newLine();
        $this->line('Nothing was written.');

        return self::SUCCESS;
    }

    private function businessDays(?string $cutover, int $limit): int
    {
        $assigned = DB::table('arbitrage_cycle_days')
            ->pluck('business_date')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->flip();

        $byDate = [];

        foreach (DB::table('store_daily_cash_records')
            ->when($cutover, fn ($q) => $q->whereDate('business_date', '>=', $cutover))
            ->orderBy('business_date')
            ->get(['business_date', 'closed_by', 'closing_cash', 'closing_bank']) as $record) {
            $date = substr((string) $record->business_date, 0, 10);
            $closed = $record->closed_by !== null && $record->closing_cash !== null && $record->closing_bank !== null;

            $byDate[$date]['closed'] = ($byDate[$date]['closed'] ?? 0) + ($closed ? 1 : 0);
            $byDate[$date]['open'] = ($byDate[$date]['open'] ?? 0) + ($closed ? 0 : 1);
        }

        $remittances = [];

        foreach (DB::table('store_remittances')
            ->when($cutover, fn ($q) => $q->whereDate('business_date', '>=', $cutover))
            ->get(['business_date', 'status']) as $row) {
            $date = substr((string) $row->business_date, 0, 10);
            $remittances[$date][$row->status] = ($remittances[$date][$row->status] ?? 0) + 1;
        }

        $rows = [];
        $waiting = 0;

        foreach ($byDate as $date => $counts) {
            $isDay = $counts['closed'] > 0;
            $used = $assigned->has($date);

            if ($isDay && ! $used) {
                $waiting++;
            }

            $rem = $remittances[$date] ?? [];

            $rows[] = [
                $date,
                $counts['closed'],
                $counts['open'],
                ($rem['confirmed'] ?? 0).' / '.($rem['pending'] ?? 0).' / '.($rem['rejected'] ?? 0),
                $used ? 'yes' : 'no',
                $isDay ? 'yes' : 'no',
            ];
        }

        if ($rows === []) {
            $this->line('  No daily cash records found.');

            return 0;
        }

        $this->table(
            ['Date', 'Stores closed', 'Stores still open', 'Remittances (confirmed/pending/rejected)', 'In a finished cycle', 'Counts as a business day'],
            array_slice($rows, -$limit)
        );

        if (count($rows) > $limit) {
            $this->line('  Showing the last '.$limit.' of '.count($rows).' days (use --rows=N for more).');
        }

        return $waiting;
    }

    /** @return Collection<int, ArbitragePrincipalEntry> */
    private function principal(array $cycle): Collection
    {
        $entries = ArbitragePrincipalEntry::query()
            ->with('user:id,email')
            ->orderBy('effective_after')
            ->orderBy('id')
            ->get();

        $this->newLine();
        $this->info('Partner principal (counts only for a cycle that starts after its date)');

        if ($entries->isEmpty()) {
            $this->line('  No principal entries yet.');
        } else {
            $this->table(
                ['Partner', 'Type', 'Amount', 'Counts from after', 'Counts for the next cycle'],
                $entries->map(fn ($e) => [
                    $e->user?->email ?? '#'.$e->user_id,
                    $e->type,
                    $this->naira((string) $e->amount),
                    $e->effective_after->toDateString(),
                    $cycle['ready']
                        ? ($e->effective_after->toDateString() < $cycle['from'] ? 'yes' : 'no (cycle starts '.$cycle['from'].')')
                        : '-',
                ])->all()
            );
        }

        $profiles = ArbitragePartner::query()->with('user:id,email')->orderBy('id')->get();

        if ($profiles->isNotEmpty()) {
            $this->table(
                ['Partner', 'Profile', 'Terms accepted (current version)'],
                $profiles->map(fn ($p) => [
                    $p->user?->email ?? '#'.$p->user_id,
                    $p->status,
                    $p->terms_accepted_at !== null && $p->terms_version === (string) config('arbitrage.terms_version') ? 'yes' : 'no',
                ])->all()
            );
        }

        return $entries;
    }

    private function calculation(array $plan): void
    {
        $calc = $plan['calculation'];
        $alloc = $plan['allocation'];

        $this->newLine();
        $this->info('Profit by store for the cycle days');

        $this->table(
            ['Store', 'Closed days', 'Revenue', 'Collections', 'Collected margin', 'Operating expenses', 'Net profit'],
            array_map(fn ($s) => [
                $s['store_name'],
                $s['closed_days'],
                $this->naira($s['revenue']),
                $this->naira($s['collections']),
                $this->naira($s['collected_margin']),
                $this->naira($s['operating_expenses']),
                $this->naira($s['net_profit']),
            ], $calc['stores'])
        );

        $this->line('  Total net profit: '.$this->naira($calc['total_net_profit']));
        $this->line('  Pool: '.$this->naira($calc['pool_amount']).' at '.rtrim(rtrim(number_format((float) $calc['rate'] * 100, 2), '0'), '.').'%');

        if (! empty($calc['rules_version'])) {
            $this->line('  Overdue debts deducted: '.$this->naira($calc['overdue_debts']));
            $this->line('  Pool before the return cap: '.$this->naira($calc['pool_before_cap']));
            $this->line('  Return cap: '.$this->naira($calc['return_cap']).' over '.$calc['elapsed_days'].' day(s)');
            $this->line('  Kept by the company because of the cap: '.$this->naira($calc['excess_amount']));
        }

        $this->line('  Partner principal counted at the cycle start: '.$this->naira($alloc['total_principal']));

        foreach ($alloc['shares'] as $share) {
            $this->line('  - '.$share['name'].': principal '.$this->naira($share['principal']).', share '.$this->naira($share['amount']));
        }

        $this->line('  Remainder to the company reserve: '.$this->naira($alloc['remainder']));
    }

    /** @return list<string> */
    private function readyVerdicts(array $plan, array $cycle, Collection $entries, Collection $names): array
    {
        $calc = $plan['calculation'];
        $alloc = $plan['allocation'];
        $verdicts = [];
        $blocked = false;

        if ($cycle['unclosed_in_span'] !== []) {
            $blocked = true;
            $verdicts[] = 'On hold: a store opened a day inside this cycle and has not closed it, so the cycle cannot be finalized yet. Close it from the store page (earlier days panel).';
        }

        if (bccomp($calc['total_net_profit'], '0', 2) <= 0) {
            $verdicts[] = 'Net profit for these days is '.$this->naira($calc['total_net_profit']).', so the pool is NGN 0.00. A loss or break-even day pays nothing, but finalizing it still uses the day up.';
        }

        if (bccomp($alloc['total_principal'], '0', 2) <= 0) {
            if ($entries->isEmpty()) {
                $verdicts[] = 'No partner has any confirmed principal yet, so nothing can be shared.';
            } else {
                $earliest = $entries->map(fn ($e) => $e->effective_after->toDateString())->min();
                $verdicts[] = 'Partner principal exists, but none of it started before '.$cycle['from'].'. The earliest starts after '.$earliest
                    .'. A deposit counts only for cycles that begin after the day it was confirmed, so business days on or before '.$earliest
                    .' can never include it. Test days dated before the deposit will always show no shares.';
            }
        }

        if (! empty($calc['rules_version'])) {
            if (bccomp($calc['excess_amount'], '0', 2) > 0) {
                $verdicts[] = 'The yearly return cap limited the pool: '.$this->naira($calc['pool_before_cap']).' before the cap, '.$this->naira($calc['return_cap']).' allowed.';
            }

            if (! $calc['cover']['meets_threshold']) {
                $verdicts[] = 'Cover is below the minimum, so finalizing needs a reason.';
            }
        }

        if (! $blocked && bccomp($calc['pool_amount'], '0', 2) > 0 && bccomp($alloc['total_principal'], '0', 2) > 0) {
            $verdicts[] = 'This cycle can be finalized: pool '.$this->naira($calc['pool_amount']).', shared with '.count($alloc['shares']).' partner(s).';
        }

        return $verdicts;
    }

    private function naira(string $value): string
    {
        return 'NGN '.number_format((float) $value, 2);
    }
}
