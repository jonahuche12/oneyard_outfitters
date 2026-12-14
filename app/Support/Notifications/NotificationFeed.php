<?php

namespace App\Support\Notifications;

use App\Models\StoreCreditOffer;
use App\Models\StoreDebt;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/** Reminders computed per request, never stored. Counts only for audits (blind count kept). */
class NotificationFeed
{
    public static function forUser(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        $items = [];
        $assignment = StoreStaff::query()->where('user_id', $user->id)->whereNull('ends_at')->first();
        $store = $assignment ? DB::table('stores')->where('id', $assignment->store_id)->first() : null;

        if ($assignment && $store && ($store->is_active ?? true)) {
            $items = array_merge($items, self::storeItems($assignment, (int) $store->id));

            // Store staff (coordinator or assistant): count only, so audits stay blind.
            $storeId = (int) $store->id;
            $n = Cache::remember('notif.store.audit.count.'.$storeId, 300, function () use ($storeId) {
                $rows = app(\App\Support\Stores\StockAuditDue::class)->forStore($storeId);

                return count(array_filter($rows, fn ($r) => ! empty($r['due'])));
            });
            if ($n > 0) {
                $items[] = self::item('store-audits', 'Stock ready for audit', $n.' '.($n === 1 ? 'item in your store is' : 'items in your store are').' due for audit.', self::url('my-store.audits'), 'info');
            }
        }

        if ($user->hasPermission('stores.remittances.review')) {
            $n = DB::table('store_remittances')->where('status', 'pending')->where('submitted_by', '!=', $user->id)->count();
            if ($n > 0) {
                $items[] = self::item('confirm-remittances', 'Confirm remittances', $n.' remitted '.($n === 1 ? 'amount is' : 'amounts are').' waiting for confirmation.', self::url('store-remittances.review'), 'warn');
            }
        }

        if ($user->hasPermission('stock.audit')) {
            $ownStoreId = $assignment ? (int) $assignment->store_id : 0;
            $n = Cache::remember('notif.audit.count.'.$user->id.'.'.$ownStoreId, 300, function () use ($ownStoreId) {
                $calculator = app(\App\Support\Stores\StockAuditDue::class);
                $due = 0;
                foreach (DB::table('stores')->where('is_active', true)->where('id', '!=', $ownStoreId)->pluck('id') as $id) {
                    $due += count(array_filter($calculator->forStore((int) $id), fn ($r) => ! empty($r['due'])));
                }

                return $due;
            });
            if ($n > 0) {
                $items[] = self::item('stock-audits', 'Stock ready for audit', $n.' '.($n === 1 ? 'item is' : 'items are').' due for audit.', self::url('stock-audits.index'), 'info');
            }
        }

        if ($user->hasPermission('arbitrage.kyc.review')) {
            $n = DB::table('arbitrage_kyc_submissions')->where('status', 'submitted')->where('user_id', '!=', $user->id)->count();
            if ($n > 0) {
                $items[] = self::item('kyc-review', 'KYC waiting for review', $n.' identity '.($n === 1 ? 'submission is' : 'submissions are').' waiting.', self::url('arbitrage.kyc.index'), 'info');
            }
        }

        if ($user->hasPermission('arbitrage.prospects.manage')) {
            $n = DB::table('arbitrage_prospects')->where('status', 'new')->count();
            if ($n > 0) {
                $latest = DB::table('arbitrage_prospects')->where('status', 'new')->orderByDesc('created_at')->orderByDesc('id')->value('full_name');
                $items[] = self::item('arbitrage-prospects', 'Arbitrage interest requests', $n.' '.($n === 1 ? 'person is' : 'people are').' waiting to join the arbitrage network.'.($latest ? ' Latest: '.mb_strimwidth((string) $latest, 0, 40, '...').'.' : ''), self::url('arbitrage.prospects.index'), 'info');
            }
        }

        $items = array_merge(
            $items,
            self::leadItems($user),
            self::debtItems($user, $assignment),
            self::creditItems($user, $assignment),
            self::partnerItems($user),
            self::unapprovedPartnerItems($user),
            self::withdrawalItems($user),
            self::rewardItems($user),
            self::depositItems($user),
            self::dailyReserveItems($user),
            self::storePoolItems($user, $assignment),
            self::arbitragePoolItems($user)
        );

        return $items;
    }

    private static function storeItems(StoreStaff $a, int $storeId): array
    {
        $items = [];
        $now = now(StoreBusinessDay::timezone());
        $today = $now->toDateString();
        $url = self::url('my-store');

        $todayRecord = DB::table('store_daily_cash_records')->where('store_id', $storeId)->whereDate('business_date', $today)->first();
        $unclosedEarlier = DB::table('store_daily_cash_records')->where('store_id', $storeId)->whereNull('closed_by')->whereDate('business_date', '<', $today)->count();

        if (! $todayRecord && ! $now->isSunday()) {
            $items[] = self::item('open-day', 'Open today', 'Today\'s business day has not been opened.', $url, 'warn');
        }

        $pastClose = $now->hour >= (int) config('stores.close_reminder_hour', 17);
        if ($unclosedEarlier > 0 || ($todayRecord && $todayRecord->closed_by === null && $pastClose)) {
            $items[] = self::item('close-day', 'Close the day', $unclosedEarlier > 0 ? 'An earlier day was never closed.' : 'Today is still open. Count the cash and close it.', $url, 'warn');
        }

        if ($a->role === StoreStaff::ROLE_COORDINATOR) {
            $storeModel = \App\Models\Store::query()->find($storeId);
            $remit = $storeModel
                ? (new \App\Support\Stores\StoreCashMetrics($storeModel, $today, $today))->remittanceStatus()['latest']
                : null;

            if ($remit && bccomp((string) $remit['still_to_submit'], '0', 2) > 0) {
                $items[] = self::item(
                    'remit-funds',
                    'Remit funds',
                    '₦'.number_format((float) $remit['still_to_submit'], 2).' from the '.\Carbon\Carbon::parse($remit['business_date'])->format('j M').' close is still to be remitted.',
                    self::url('stores.remittances.manage', ['store' => $storeId]),
                    'warn'
                );
            }
        }

        return $items;
    }

    private static function hasRole(User $user, array $slugs): bool
    {
        return $user->roles()->whereIn('slug', $slugs)->exists();
    }

    private static function leadItems(User $user): array
    {
        if (! self::hasRole($user, ['admin', 'super-admin', 'sales']) || ! $user->hasPermission('leads.view')) {
            return [];
        }

        $n = DB::table('leads')->where('status', 'new')->count();

        if ($n === 0) {
            return [];
        }

        return [self::item(
            'new-leads',
            'New leads',
            $n.' new '.($n === 1 ? 'lead is' : 'leads are').' waiting for follow-up.',
            self::url('leads.index'),
            'info'
        )];
    }

    /** Open debts due within the window (or overdue) that still have a balance. Admins see all stores, a coordinator only their own. */
    private static function debtItems(User $user, ?StoreStaff $assignment): array
    {
        $isAdmin = self::hasRole($user, ['admin', 'super-admin']);
        $isCoordinator = $assignment !== null && $assignment->role === StoreStaff::ROLE_COORDINATOR;

        if (! $isAdmin && ! $isCoordinator) {
            return [];
        }

        $tz = StoreBusinessDay::timezone();
        $today = now($tz)->toDateString();
        $until = now($tz)->addDays(max(0, (int) config('stores.due_soon_days', 3)))->toDateString();

        $query = StoreDebt::query()
            ->where('status', StoreDebt::STATUS_OPEN)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $until)
            ->whereIn('store_id', DB::table('stores')->where('is_active', true)->select('id'));

        if (! $isAdmin) {
            $query->where('store_id', $assignment->store_id);
        }

        $byStore = [];

        foreach ($query->get() as $debt) {
            if (bccomp($debt->outstandingAmount(), '0', 2) <= 0) {
                continue;
            }

            $due = substr((string) $debt->due_date, 0, 10);
            $row = $byStore[$debt->store_id] ?? ['overdue' => 0, 'soon' => 0];
            $row[$due < $today ? 'overdue' : 'soon']++;
            $byStore[$debt->store_id] = $row;
        }

        if ($byStore === []) {
            return [];
        }

        uasort($byStore, fn ($a, $b) => [$b['overdue'], $b['soon']] <=> [$a['overdue'], $a['soon']]);

        $shown = array_slice($byStore, 0, 5, true);
        $more = count($byStore) - count($shown);
        $names = DB::table('stores')->whereIn('id', array_keys($shown))->pluck('name', 'id');
        $items = [];

        foreach ($shown as $storeId => $row) {
            $parts = [];

            if ($row['overdue'] > 0) {
                $parts[] = $row['overdue'].' overdue';
            }

            if ($row['soon'] > 0) {
                $parts[] = $row['soon'].' due soon';
            }

            $items[] = self::item(
                'debts-due-'.$storeId,
                'Debts due',
                ($names[$storeId] ?? 'Store').': '.implode(', ', $parts).'.',
                self::url('stores.debts.index', ['store' => $storeId]),
                $row['overdue'] > 0 ? 'warn' : 'info'
            );
        }

        if ($more > 0) {
            $items[] = self::item(
                'debts-due-more',
                'More debts due',
                $more.' more '.($more === 1 ? 'store has' : 'stores have').' debts due.',
                self::url('stores.index'),
                'info'
            );
        }

        return $items;
    }

    /** What an arbitrage partner still has to do before depositing. */
    private static function partnerItems(User $user): array
    {
        $partner = DB::table('arbitrage_partners')->where('user_id', $user->id)->where('status', 'active')->first();

        if (! $partner) {
            return [];
        }

        if ($partner->terms_accepted_at === null || (string) $partner->terms_version !== (string) config('arbitrage.terms_version')) {
            return [self::item(
                'partner-terms',
                'Accept the partnership terms',
                'Accept the current terms to be able to deposit.',
                self::url('arbitrage.partner.show'),
                'warn'
            )];
        }

        $statuses = DB::table('arbitrage_kyc_submissions')->where('user_id', $user->id)->pluck('status')->all();

        if (in_array('approved', $statuses, true) || in_array('submitted', $statuses, true)) {
            return [];
        }

        return [self::item(
            'partner-kyc',
            'Complete identity verification',
            in_array('rejected', $statuses, true)
                ? 'Your last submission was not approved. Please submit it again.'
                : 'Verify your identity before you deposit.',
            self::url('arbitrage.partner.kyc.create'),
            'warn'
        )];
    }

    /** Active partners who do not have an approved KYC yet (not submitted, or waiting for review). */
    private static function unapprovedPartnerItems(User $user): array
    {
        if (! self::hasRole($user, ['admin', 'super-admin']) || ! $user->hasPermission('arbitrage.view')) {
            return [];
        }

        $n = DB::table('arbitrage_partners')
            ->where('status', 'active')
            ->whereNotIn('user_id', DB::table('arbitrage_kyc_submissions')->where('status', 'approved')->select('user_id'))
            ->count();

        if ($n === 0) {
            return [];
        }

        return [self::item(
            'partners-kyc',
            'Partners without approved KYC',
            $n.' '.($n === 1 ? 'partner has' : 'partners have').' no approved identity verification.',
            self::url('arbitrage.partners.index'),
            'info'
        )];
    }

    /** Dispatched credit offers due within the window (or overdue) that still have a balance. */
    private static function creditItems(User $user, ?StoreStaff $assignment): array
    {
        $isAdmin = self::hasRole($user, ['admin', 'super-admin']) && $user->hasPermission('stores.credit.view');
        $isCoordinator = $assignment !== null && $assignment->role === StoreStaff::ROLE_COORDINATOR;

        if (! $isAdmin && ! $isCoordinator) {
            return [];
        }

        $tz = StoreBusinessDay::timezone();
        $today = now($tz)->toDateString();
        $until = now($tz)->addDays(max(0, (int) config('stores.due_soon_days', 3)))->toDateString();

        $query = StoreCreditOffer::query()
            ->where('status', StoreCreditOffer::STATUS_DISPATCHED)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $until)
            ->whereIn('store_id', DB::table('stores')->where('is_active', true)->select('id'));

        if (! $isAdmin) {
            $query->where('store_id', $assignment->store_id);
        }

        $byStore = [];

        foreach ($query->get() as $offer) {
            if (bccomp($offer->outstandingAmount(), '0', 2) <= 0) {
                continue;
            }

            $due = substr((string) $offer->due_date, 0, 10);
            $row = $byStore[$offer->store_id] ?? ['overdue' => 0, 'soon' => 0];
            $row[$due < $today ? 'overdue' : 'soon']++;
            $byStore[$offer->store_id] = $row;
        }

        if ($byStore === []) {
            return [];
        }

        uasort($byStore, fn ($a, $b) => [$b['overdue'], $b['soon']] <=> [$a['overdue'], $a['soon']]);

        $shown = array_slice($byStore, 0, 5, true);
        $more = count($byStore) - count($shown);
        $names = DB::table('stores')->whereIn('id', array_keys($shown))->pluck('name', 'id');
        $url = $isAdmin ? self::url('store-credit.manage.index') : self::url('my-store.credit');
        $items = [];

        foreach ($shown as $storeId => $row) {
            $parts = [];

            if ($row['overdue'] > 0) {
                $parts[] = $row['overdue'].' overdue';
            }

            if ($row['soon'] > 0) {
                $parts[] = $row['soon'].' due soon';
            }

            $items[] = self::item(
                'credits-due-'.$storeId,
                'Credits due',
                ($names[$storeId] ?? 'Store').': '.implode(', ', $parts).'.',
                $url,
                $row['overdue'] > 0 ? 'warn' : 'info'
            );
        }

        if ($more > 0) {
            $items[] = self::item(
                'credits-due-more',
                'More credits due',
                $more.' more '.($more === 1 ? 'store has' : 'stores have').' credits due.',
                $url,
                'info'
            );
        }

        return $items;
    }

    /** Withdrawals waiting for a decision or payment. A person cannot act on their own request, so those are excluded. */
    private static function withdrawalItems(User $user): array
    {
        if (! $user->hasPermission('earnings.withdrawals.manage')) {
            return [];
        }

        $counts = DB::table('staff_withdrawals')
            ->whereIn('status', ['requested', 'approved'])
            ->where('user_id', '!=', $user->id)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $toApprove = (int) ($counts['requested'] ?? 0);
        $toPay = (int) ($counts['approved'] ?? 0);

        if ($toApprove + $toPay === 0) {
            return [];
        }

        $parts = [];

        if ($toApprove > 0) {
            $parts[] = $toApprove.' to approve';
        }

        if ($toPay > 0) {
            $parts[] = $toPay.' to pay';
        }

        return [self::item(
            'withdrawals-waiting',
            'Withdrawals waiting',
            implode(', ', $parts).'.',
            self::url('earnings.withdrawals.index'),
            'warn'
        )];
    }

    /** Failed, unknown or flagged customer rewards, for people who manage rewards. */
    private static function rewardItems(User $user): array
    {
        if (! $user->hasPermission('rewards.manage')) {
            return [];
        }

        $count = (int) Cache::remember('notif.rewards.attention', 120, function () {
            return DB::table('customer_rewards')
                ->where(function ($q): void {
                    $q->whereIn('status', ['failed', 'unknown'])->orWhereNotNull('needs_review_at');
                })
                ->count();
        });

        if ($count === 0) {
            return [];
        }

        return [self::item(
            'rewards-attention',
            'Rewards need attention',
            $count.' reward'.($count === 1 ? '' : 's').' failed, unclear or flagged for review.',
            self::url('rewards.manage.index', ['tab' => 'attention']),
            'warn'
        )];
    }

    /** Pending partner deposits waiting for a confirm or reject decision. */
    private static function depositItems(User $user): array
    {
        if (! $user->hasPermission('arbitrage.deposits.confirm')) {
            return [];
        }

        $n = DB::table('arbitrage_deposits')
            ->where('status', 'pending')
            ->where('user_id', '!=', $user->id)
            ->where('submitted_by', '!=', $user->id)
            ->count();

        if ($n === 0) {
            return [];
        }

        return [self::item(
            'arbitrage-deposits',
            'Partner deposits to confirm',
            $n.' partner '.($n === 1 ? 'deposit is' : 'deposits are').' waiting to be confirmed or rejected.',
            self::url('arbitrage.deposits.index'),
            'warn'
        )];
    }

    /**
     * Store pool cycles that are complete. Finalizers see every store; a store
     * coordinator sees their own. Ready is cached for two minutes and shared.
     */
    /** Closed days whose daily reserve is waiting for finance to transfer and confirm. */
    private static function dailyReserveItems(User $user): array
    {
        if (! $user->hasPermission(\App\Actions\Stores\ConfirmStoreDailyReserve::PERMISSION)) {
            return [];
        }

        // The confirm action refuses people who work in the store, so do not count those days.
        $rows = \App\Models\StoreDailyReserve::query()
            ->where('status', \App\Models\StoreDailyReserve::STATUS_PENDING)
            ->get(['id', 'store_id', 'amount'])
            ->reject(fn ($r) => \App\Actions\Stores\SpendStoreReserve::isStoreStaff((int) $r->store_id, (int) $user->id));

        $days = $rows->count();
        $total = $rows->reduce(fn ($c, $r) => bcadd($c, (string) $r->amount, 2), '0.00');

        if ($days === 0) {
            return [];
        }

        return [self::item(
            'daily-reserves-pending',
            'Daily reserves waiting for transfer',
            $days.' '.($days === 1 ? 'day has' : 'days have').' ₦'.number_format((float) $total, 2).' waiting to be transferred and confirmed.',
            self::url('store-reserves.index'),
            'warn'
        )];
    }

    private static function storePoolItems(User $user, ?StoreStaff $assignment): array
    {
        $canFinalize = $user->hasPermission(\App\Policies\StorePoolPolicy::FINALIZE_PERMISSION);
        $isCoordinator = $assignment !== null && $assignment->role === StoreStaff::ROLE_COORDINATOR;

        if (! $canFinalize && ! $isCoordinator) {
            return [];
        }

        $ready = Cache::remember('notif.store-pools.ready', 120, function () {
            $out = [];

            foreach (\App\Models\Store::query()->where('is_active', true)->orderBy('name')->get() as $store) {
                $cycle = (new \App\Support\Stores\StorePoolCycleBuilder($store))->next();

                if (! empty($cycle['ready'])) {
                    $out[(int) $store->id] = (string) $store->name;
                }
            }

            return $out;
        });

        if ($ready === []) {
            return [];
        }

        if ($canFinalize) {
            $shown = array_slice($ready, 0, 5, true);
            $rest = array_slice($ready, 5, null, true);
            $items = [];

            foreach ($shown as $storeId => $name) {
                $items[] = self::item(
                    'store-pool-ready-'.$storeId,
                    'Store pool ready to finalize',
                    $name.': the pool cycle is complete and ready to be finalized.',
                    self::url('stores.pool.show', ['store' => $storeId]),
                    'warn'
                );
            }

            if ($rest !== []) {
                $items[] = self::item(
                    'store-pool-ready-more',
                    'More store pools ready',
                    count($rest).' more '.(count($rest) === 1 ? 'store has a pool' : 'stores have pools').' ready to finalize.',
                    self::url('stores.pool.show', ['store' => array_key_first($rest)]),
                    'warn'
                );
            }

            return $items;
        }

        $storeId = (int) $assignment->store_id;

        if (! isset($ready[$storeId])) {
            return [];
        }

        return [self::item(
            'store-pool-ready-'.$storeId,
            'Your store pool is ready',
            'The pool cycle for '.$ready[$storeId].' is complete. Finance will review and finalize it.',
            self::url('stores.pool.show', ['store' => $storeId]),
            'info'
        )];
    }

    /** The arbitrage cycle, once it is complete. Finalizers act on it; viewers (admin) are told it is waiting. */
    private static function arbitragePoolItems(User $user): array
    {
        $canFinalize = $user->hasPermission(\App\Policies\ArbitragePoolPolicy::FINALIZE);
        $canView = $user->hasPermission(\App\Policies\ArbitragePoolPolicy::VIEW);

        if (! $canFinalize && ! $canView) {
            return [];
        }

        $cycle = Cache::remember('notif.arbitrage-pool.ready', 120, function () {
            $next = (new \App\Support\Arbitrage\ArbitrageCycleBuilder())->next();

            return [
                'ready' => (bool) ($next['ready'] ?? false),
                'open_days' => count($next['unclosed_in_span'] ?? []),
            ];
        });

        if (! $cycle['ready']) {
            return [];
        }

        $hold = $cycle['open_days'] > 0
            ? ' It is on hold: '.$cycle['open_days'].' store '.($cycle['open_days'] === 1 ? 'day is' : 'days are').' still open.'
            : '';

        return [self::item(
            'arbitrage-pool-ready',
            $canFinalize ? 'Arbitrage pool ready to finalize' : 'Arbitrage pool ready',
            ($canFinalize
                ? 'The arbitrage cycle is complete and ready to be finalized.'
                : 'The arbitrage cycle is complete and waiting for finance to finalize it.').$hold,
            self::url('arbitrage.pools.index'),
            $canFinalize ? 'warn' : 'info'
        )];
    }

    private static function url(string $route, array $parameters = []): string
    {
        return Route::has($route) ? route($route, $parameters, false) : '#';
    }

    private static function item(string $key, string $title, string $text, string $url, string $level): array
    {
        return compact('key', 'title', 'text', 'url', 'level');
    }
}
