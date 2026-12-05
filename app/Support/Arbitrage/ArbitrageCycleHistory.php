<?php

namespace App\Support\Arbitrage;

use Illuminate\Support\Facades\DB;

/**
 * Read-only: every complete block of N closed business days, oldest first,
 * ignoring which cycles were already saved. A business day is a date on which at
 * least one store has a closed daily cash record. Used for replays and what-ifs.
 */
class ArbitrageCycleHistory
{
    /** @return list<array{cycle_number: int, from: string, to: string, days: list<string>, previous_end: ?string}> */
    public static function complete(?string $from = null): array
    {
        $size = max(1, (int) config('arbitrage.cycle_days', 6));
        $start = $from ?? config('arbitrage.cutover_date');
        $start = $start ? substr((string) $start, 0, 10) : null;

        $dates = DB::table('store_daily_cash_records')
            ->whereNotNull('closed_by')
            ->whereNotNull('closing_cash')
            ->whereNotNull('closing_bank')
            ->when($start, fn ($q) => $q->whereDate('business_date', '>=', $start))
            ->distinct()
            ->orderBy('business_date')
            ->pluck('business_date')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->values()
            ->all();

        $cycles = [];
        $previousEnd = null;

        foreach (array_chunk($dates, $size) as $chunk) {
            if (count($chunk) < $size) {
                break;
            }

            $cycles[] = [
                'cycle_number' => count($cycles) + 1,
                'from' => $chunk[0],
                'to' => $chunk[$size - 1],
                'days' => $chunk,
                'previous_end' => $previousEnd,
            ];

            $previousEnd = $chunk[$size - 1];
        }

        return $cycles;
    }
}
