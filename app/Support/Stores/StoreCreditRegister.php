<?php

namespace App\Support\Stores;

use App\Models\StoreCreditOffer;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-only register of cash credit still owed to the stores: one row per dispatched
 * offer with a balance. Overdue is computed against the Lagos day, never stored.
 *
 * Filters: store_id, q (name or phone), overdue_only.
 */
class StoreCreditRegister
{
    private string $today;

    public function __construct(?string $today = null)
    {
        $this->today = $today
            ?? Carbon::now(config('stores.timezone', 'Africa/Lagos'))->toDateString();
    }

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array<string, mixed>}
     */
    public function build(array $filters = []): array
    {
        $query = StoreCreditOffer::query()
            ->with('store')
            ->withSum('repayments', 'amount')
            ->where('status', StoreCreditOffer::STATUS_DISPATCHED);

        if (! empty($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }

        $term = trim((string) ($filters['q'] ?? ''));
        if ($term !== '') {
            // Wildcard characters typed by the user are dropped, not interpreted.
            $like = '%'.str_replace(['%', '_'], '', $term).'%';
            $digits = preg_replace('/\D+/', '', $term);

            $query->where(function ($q) use ($like, $digits) {
                $q->where('person_name', 'like', $like)
                    ->orWhere('person_phone', 'like', $like);

                if ($digits !== '') {
                    $q->orWhere('phone_normalized', 'like', '%'.$digits.'%');
                }
            });
        }

        $rows = $query->get()
            ->map(fn (StoreCreditOffer $offer) => $this->row($offer))
            ->filter(fn (array $row) => bccomp($row['outstanding'], '0', 2) > 0)
            ->when(! empty($filters['overdue_only']), fn (Collection $c) => $c->filter(fn (array $row) => $row['overdue']))
            ->sort(function (array $a, array $b) {
                // Most overdue first, then the soonest due date, then the oldest offer.
                return [$b['days_overdue'], $a['due_date'], $a['offer']->id]
                    <=> [$a['days_overdue'], $b['due_date'], $b['offer']->id];
            })
            ->values();

        return ['rows' => $rows, 'totals' => $this->totals($rows)];
    }

    public function today(): string
    {
        return $this->today;
    }

    /** @return array<string, mixed> */
    private function row(StoreCreditOffer $offer): array
    {
        $repaid = $this->money($offer->repayments_sum_amount ?? 0);
        $outstanding = bcsub($this->money($offer->repayable_amount), $repaid, 2);
        if (bccomp($outstanding, '0', 2) < 0) {
            $outstanding = '0.00';
        }

        $due = $offer->due_date->toDateString();
        $overdue = $due < $this->today;
        $days = $overdue
            ? (int) abs(Carbon::parse($due)->diffInDays(Carbon::parse($this->today)))
            : 0;

        return [
            'offer' => $offer,
            'store_name' => $offer->store?->name,
            'repaid' => $repaid,
            'outstanding' => $outstanding,
            'due_date' => $due,
            'overdue' => $overdue,
            'days_overdue' => $days,
        ];
    }

    /** @return array<string, mixed> */
    private function totals(Collection $rows): array
    {
        $outstanding = '0.00';
        $overdueAmount = '0.00';

        foreach ($rows as $row) {
            $outstanding = bcadd($outstanding, $row['outstanding'], 2);

            if ($row['overdue']) {
                $overdueAmount = bcadd($overdueAmount, $row['outstanding'], 2);
            }
        }

        return [
            'outstanding' => $outstanding,
            'overdue_amount' => $overdueAmount,
            'offers' => $rows->count(),
            'overdue_offers' => $rows->where('overdue', true)->count(),
            // One person can hold offers at several stores; people are matched by phone.
            'people' => $rows->map(fn (array $row) => $row['offer']->phone_normalized)->unique()->count(),
        ];
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
