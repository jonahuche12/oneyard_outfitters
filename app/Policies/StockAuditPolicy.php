<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;

class StockAuditPolicy
{
    public const AUDIT_PERMISSION = 'stock.audit';

    /**
     * Called as: Gate::authorize('view', [StockAudit::class, $store]).
     * Auditors see any store's audits; the store's own staff see theirs (read-only).
     */
    public function view(User $user, Store $store): bool
    {
        return $user->is_active
            && ($user->hasPermission(self::AUDIT_PERMISSION)
                || $this->worksIn($user, $store->id));
    }

    /**
     * Called as: Gate::authorize('record', [StockAudit::class, $store]).
     * Nobody audits the stock of a store they work in, whatever their role.
     */
    public function record(User $user, Store $store): bool
    {
        return $user->is_active
            && $store->is_active
            && $user->hasPermission(self::AUDIT_PERMISSION)
            && ! $this->worksIn($user, $store->id);
    }

    /**
     * Called as: Gate::authorize('redo', [StockAudit::class, $store]).
     * Same people as recording: auditors who do not work in the store. The
     * 48-hour window and the one-redo rule are enforced by RedoStockAudit.
     */
    public function redo(User $user, Store $store): bool
    {
        return $this->record($user, $store);
    }

    /**
     * Called as: Gate::authorize('viewOverview', StockAudit::class).
     * The cross-store audit overview is for auditors only.
     */
    public function viewOverview(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::AUDIT_PERMISSION);
    }

    private function worksIn(User $user, int $storeId): bool
    {
        return StoreStaff::query()
            ->active()
            ->where('store_id', $storeId)
            ->where('user_id', $user->id)
            ->exists();
    }
}
