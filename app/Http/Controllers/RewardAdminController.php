<?php

namespace App\Http\Controllers;

use App\Models\CustomerReward;
use App\Actions\Rewards\RetryRewardDelivery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RewardAdminController extends Controller
{
    private const TABS = ['attention', 'progress', 'delivered', 'closed', 'all'];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CustomerReward::class);

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'attention';

        $scope = [
            'attention' => fn ($q) => $q->where(function ($w): void {
                $w->whereIn('status', [CustomerReward::STATUS_FAILED, CustomerReward::STATUS_UNKNOWN])
                    ->orWhereNotNull('needs_review_at');
            }),
            'progress' => fn ($q) => $q->whereIn('status', [
                CustomerReward::STATUS_PENDING, CustomerReward::STATUS_SENT,
                CustomerReward::STATUS_CLAIMED, CustomerReward::STATUS_DELIVERING,
            ]),
            'delivered' => fn ($q) => $q->where('status', CustomerReward::STATUS_DELIVERED),
            'closed' => fn ($q) => $q->whereIn('status', [CustomerReward::STATUS_CANCELLED, CustomerReward::STATUS_EXPIRED]),
            'all' => fn ($q) => $q,
        ];

        $counts = [];
        foreach ($scope as $key => $apply) {
            $counts[$key] = $apply(CustomerReward::query())->count();
        }

        $search = trim((string) $request->query('q', ''));
        $storeId = $request->integer('store_id') ?: null;

        $query = $scope[$tab](CustomerReward::query())
            ->with(['sale:id,sale_number', 'store:id,name'])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($w) use ($search): void {
                    $w->whereHas('sale', fn ($s) => $s->where('sale_number', 'like', '%'.$search.'%'));
                    if (preg_match('/^\d{4}$/', $search)) {
                        $w->orWhere('phone', 'like', '%'.$search);
                    }
                });
            })
            ->orderByDesc('id');

        return view('rewards.manage.index', [
            'rewards' => $query->paginate(20)->withQueryString(),
            'tab' => $tab,
            'counts' => $counts,
            'search' => $search,
            'storeId' => $storeId,
            'stores' => Store::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(CustomerReward $reward): View
    {
        Gate::authorize('view', $reward);

        $reward->load(['sale:id,sale_number', 'store:id,name', 'events.actor:id,name']);

        return view('rewards.manage.show', [
            'reward' => $reward,
            'canRetry' => Gate::allows('retry', $reward),
            'canReview' => Gate::allows('markReviewed', $reward),
        ]);
    }

    public function retry(Request $request, CustomerReward $reward, RetryRewardDelivery $retry): RedirectResponse
    {
        Gate::authorize('retry', $reward);

        try {
            $retry->execute($request->user(), $reward->id, (string) $request->input('reason', ''));
        } catch (ValidationException $e) {
            return redirect()->route('rewards.manage.show', $reward)
                ->withErrors($e->errors())->withInput()->with('reopen', 'reward-retry');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return redirect()->route('rewards.manage.show', $reward)->with('status', 'The delivery was retried.');
    }

    public function markReviewed(Request $request, CustomerReward $reward): RedirectResponse
    {
        Gate::authorize('markReviewed', $reward);

        try {
            app(\App\Actions\Rewards\MarkRewardReviewed::class)
                ->execute($request->user(), $reward->id, (string) $request->input('review_note', ''));
        } catch (ValidationException $e) {
            return redirect()->route('rewards.manage.show', $reward)
                ->withErrors($e->errors())->withInput()->with('reopen', 'reward-review');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return redirect()->route('rewards.manage.show', $reward)->with('status', 'The review flag was cleared.');
    }
}
