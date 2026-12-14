<?php

namespace App\Http\Controllers;

use App\Models\CustomerReward;
use App\Models\Store;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RewardReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CustomerReward::class);

        $tz = StoreBusinessDay::timezone();
        $from = $this->day($request->query('from'), $tz);
        $to = $this->day($request->query('to'), $tz);
        if (! $from || ! $to || $from->gt($to)) {
            $to = Carbon::now($tz)->startOfDay();
            $from = $to->copy()->subDays(29);
        }
        $start = $from->copy()->startOfDay()->setTimezone('UTC');
        $end = $to->copy()->endOfDay()->setTimezone('UTC');
        $storeId = $request->integer('store_id') ?: null;

        $created = CustomerReward::query()
            ->whereBetween('created_at', [$start, $end])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->selectRaw('status, COUNT(*) as n, COALESCE(SUM(reward_amount), 0) as total')
            ->groupBy('status')->get()->keyBy('status');

        $delivered = fn () => CustomerReward::query()
            ->where('status', CustomerReward::STATUS_DELIVERED)
            ->whereBetween('delivered_at', [$start, $end])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId));

        $spent = $delivered()->selectRaw('COUNT(*) as n, COALESCE(SUM(reward_amount), 0) as total')->first();
        $byNetwork = $delivered()->selectRaw('network, COUNT(*) as n, SUM(reward_amount) as total')
            ->groupBy('network')->orderByDesc('total')->get();

        $createdByStore = CustomerReward::query()
            ->whereBetween('created_at', [$start, $end])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->selectRaw('store_id, COUNT(*) as n, SUM(reward_amount) as total')
            ->groupBy('store_id')->get()->keyBy('store_id');
        $spentByStore = $delivered()->selectRaw('store_id, COUNT(*) as n, SUM(reward_amount) as total')
            ->groupBy('store_id')->get()->keyBy('store_id');
        $names = Store::query()->whereIn('id', $createdByStore->keys()->merge($spentByStore->keys())->unique())->pluck('name', 'id');
        $byStore = $names->map(fn ($name, $id) => [
            'name' => $name,
            'created_n' => (int) ($createdByStore[$id]->n ?? 0),
            'created_total' => (string) ($createdByStore[$id]->total ?? '0'),
            'spent_n' => (int) ($spentByStore[$id]->n ?? 0),
            'spent_total' => (string) ($spentByStore[$id]->total ?? '0'),
        ])->sortByDesc(fn ($r) => (float) $r['spent_total'])->values();

        $sum = function (array $statuses) use ($created): array {
            $n = 0;
            $t = 0.0;
            foreach ($statuses as $st) {
                $n += (int) ($created[$st]->n ?? 0);
                $t += (float) ($created[$st]->total ?? 0);
            }

            return ['n' => $n, 'total' => $t];
        };

        return view('rewards.manage.report', [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'storeId' => $storeId,
            'stores' => Store::query()->orderBy('name')->get(['id', 'name']),
            'createdAll' => $sum(array_keys($created->all())),
            'pending' => $sum([CustomerReward::STATUS_PENDING, CustomerReward::STATUS_SENT]),
            'committed' => $sum([CustomerReward::STATUS_CLAIMED, CustomerReward::STATUS_DELIVERING, CustomerReward::STATUS_UNKNOWN]),
            'failed' => $sum([CustomerReward::STATUS_FAILED]),
            'closed' => $sum([CustomerReward::STATUS_CANCELLED, CustomerReward::STATUS_EXPIRED]),
            'spent' => ['n' => (int) $spent->n, 'total' => (float) $spent->total],
            'byNetwork' => $byNetwork,
            'byStore' => $byStore,
        ]);
    }

    private function day(mixed $value, string $tz): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $d = Carbon::createFromFormat('!Y-m-d', $value, $tz);

        return $d && $d->format('Y-m-d') === $value ? $d : null;
    }
}
