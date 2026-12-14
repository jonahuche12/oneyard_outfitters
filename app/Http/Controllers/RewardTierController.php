<?php

namespace App\Http\Controllers;

use App\Actions\Rewards\UpdateRewardTier;
use App\Models\CustomerReward;
use App\Models\RewardTier;
use App\Models\RewardTierAudit;
use App\Support\Rewards\RewardTierResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RewardTierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewTiers', CustomerReward::class);

        $try = trim((string) $request->query('try', ''));

        return view('rewards.manage.tiers', [
            'tiers' => RewardTier::query()->orderBy('min_amount')->get(),
            'audits' => RewardTierAudit::query()
                ->with(['actor:id,name', 'tier:id,min_amount'])
                ->orderByDesc('id')
                ->limit(25)
                ->get(),
            'canManage' => Gate::allows('manageTiers', CustomerReward::class),
            'try' => $try,
            'tryChecked' => $try !== '',
            'tryResult' => $try !== '' ? app(RewardTierResolver::class)->resolve($try) : null,
        ]);
    }

    public function store(Request $request, UpdateRewardTier $action): RedirectResponse
    {
        Gate::authorize('manageTiers', CustomerReward::class);

        try {
            $action->create($request->user(), $request->only(['min_amount', 'reward_amount', 'reason']));
        } catch (ValidationException $e) {
            return redirect()->route('rewards.tiers.index')
                ->withErrors($e->errors())->withInput()->with('reopen', 'tier-add');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return redirect()->route('rewards.tiers.index')->with('status', 'The reward tier was added.');
    }

    public function update(Request $request, RewardTier $tier, UpdateRewardTier $action): RedirectResponse
    {
        Gate::authorize('manageTiers', CustomerReward::class);

        try {
            $action->update(
                $request->user(),
                $tier->id,
                $request->only(['reward_amount', 'is_active', 'confirm_none', 'reason'])
            );
        } catch (ValidationException $e) {
            return redirect()->route('rewards.tiers.index')
                ->withErrors($e->errors())->withInput()->with('reopen', 'tier-edit-'.$tier->id);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return redirect()->route('rewards.tiers.index')->with('status', 'The reward tier was updated.');
    }
}
