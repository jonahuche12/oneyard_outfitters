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
            'canSwitch' => Gate::allows('switchFeature', CustomerReward::class),
            'rewardsOn' => \App\Support\Rewards\RewardsFeature::enabled(),
        ]);
    }

    public function show(CustomerReward $reward): View
    {
        Gate::authorize('view', $reward);

        $reward->load(['sale:id,sale_number', 'store:id,name', 'customer:id,email', 'events.actor:id,name']);

        return view('rewards.manage.show', [
            'reward' => $reward,
            'canRetry' => Gate::allows('retry', $reward),
            'canReview' => Gate::allows('markReviewed', $reward),
            'canResend' => Gate::allows('resendLink', $reward),
            'resendHint' => $this->resendHint($reward),
            'hasEmail' => filled($reward->customer?->email),
            'whatsappOn' => (bool) config('services.whatsapp.enabled'),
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

    public function resendLink(Request $request, CustomerReward $reward): RedirectResponse
    {
        Gate::authorize('resendLink', $reward);

        $channels = array_values(array_intersect(['email', 'whatsapp'], (array) $request->input('channels', [])));

        try {
            $result = app(\App\Actions\Rewards\ResendRewardLink::class)
                ->execute($request->user(), $reward->id, (string) $request->input('resend_reason', ''), $channels);
        } catch (ValidationException $e) {
            $errors = [];
            foreach ($e->errors() as $key => $messages) {
                $errors['resend_'.$key] = $messages;
            }

            return redirect()->route('rewards.manage.show', $reward)
                ->withErrors($errors)->withInput()->with('reopen', 'reward-resend');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        $message = $result->status === CustomerReward::STATUS_DELIVERED
            ? 'The vendor shows this reward was already delivered, so it was marked delivered and no link was sent.'
            : 'A new claim link is on its way. The old link no longer works.';

        return redirect()->route('rewards.manage.show', $reward)->with('status', $message);
    }

    /** Why the Resend button is hidden, for staff who could otherwise use it. */
    private function resendHint(CustomerReward $reward): ?string
    {
        if (Gate::allows('resendLink', $reward) || ! auth()->user()?->hasPermission('rewards.manage')) {
            return null;
        }

        return match ($reward->status) {
            CustomerReward::STATUS_UNKNOWN => 'The vendor result is still being confirmed. The link can be resent once it settles as failed.',
            CustomerReward::STATUS_CLAIMED, CustomerReward::STATUS_DELIVERING => 'Delivery is in progress, so the link cannot be resent.',
            CustomerReward::STATUS_DELIVERED => 'This reward was already credited.',
            CustomerReward::STATUS_CANCELLED => 'This reward was cancelled.',
            default => 'The link has already been resent the maximum number of times.',
        };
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

    /** Super admin only: turn the whole rewards feature on or off, with a reason. */
    public function switchFeature(Request $request): RedirectResponse
    {
        Gate::authorize('switchFeature', CustomerReward::class);

        $value = $request->input('enabled');

        if (! in_array($value, ['0', '1'], true)) {
            abort(422, 'Choose on or off.');
        }

        try {
            app(\App\Actions\Rewards\SetRewardsEnabled::class)
                ->execute($request->user(), $value === '1', (string) $request->input('switch_reason', ''));
        } catch (ValidationException $e) {
            $errors = [];
            foreach ($e->errors() as $key => $messages) {
                $errors['switch_'.$key] = $messages;
            }

            return redirect()->route('rewards.manage.index')
                ->withErrors($errors)->withInput()->with('reopen', 'rewards-switch');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return redirect()->route('rewards.manage.index')
            ->with('status', $value === '1' ? 'Rewards are now switched on.' : 'Rewards are now switched off.');
    }
}
