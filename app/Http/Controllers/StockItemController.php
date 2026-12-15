<?php

namespace App\Http\Controllers;

use App\Actions\Stock\CreateStockItem;
use App\Actions\Stock\AddStockQuantity;
use App\Actions\Stock\UpdateStockItem;
use App\Models\StockItem;
use App\Models\StockItemPhoto;
use App\Models\StockLevel;
use App\Models\Store;
use Illuminate\Support\Facades\Storage;
use App\Models\StoreStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockItemController extends Controller
{
    /** Where "Back to Store" goes: the user's own store first, else the store being viewed. */
    private function backUrl(?int $selectedStoreId): string
    {
        $assignment = request()->user()?->activeStoreAssignment;

        if ($assignment && in_array($assignment->role, ['coordinator', 'assistant'], true)) {
            return route('stores.show', $assignment->store_id);
        }

        if ($selectedStoreId) {
            return route('stores.show', $selectedStoreId);
        }

        return \Illuminate\Support\Facades\Route::has('stores.index')
            ? route('stores.index')
            : route('dashboard');
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $assignment = $user->activeStoreAssignment;
        $isAdministrator = $user->is_active && $user->hasPermission('stores.manage');

        abort_unless($isAdministrator || $assignment, 403);

        if ($isAdministrator) {
            $validated = $request->validate([
                'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            ]);
            $selectedStoreId = filled($validated['store_id'] ?? null)
                ? (int) $validated['store_id']
                : null;

            if ($selectedStoreId === null) {
                $defaultId = Store::query()
                    ->orderByRaw("CASE WHEN type = 'warehouse' THEN 0 ELSE 1 END")
                    ->orderBy('name')
                    ->value('id');

                if ($defaultId) {
                    return redirect()->route('stock.index', ['store_id' => $defaultId]);
                }
            }

            $levelQuery = fn ($query) => $selectedStoreId
                ? $query->where('store_id', $selectedStoreId)
                : $query;

            $items = StockItem::query()
                ->with(['store', 'creator', 'photos', 'levels' => $levelQuery])
                ->whereHas('levels', $levelQuery)
                ->latest()
                ->paginate(20)
                ->withQueryString();

            return view('stock.index', [
                'items' => $items,
                'stores' => Store::query()->orderBy('name')->get(),
                'selectedStoreId' => $selectedStoreId,
                'backUrl' => $this->backUrl($selectedStoreId),
                'isAdministrator' => true,
                'canManageItems' => false,
                'dashboard' => $selectedStoreId
                    ? \App\Support\Stores\StockDashboardData::forStore(
                        Store::query()->findOrFail($selectedStoreId),
                        $request->query('unit')
                    )
                    : null,
            ]);
        }

        $items = StockItem::query()
            ->with([
                'store',
                'creator',
                'photos',
                'levels' => fn ($query) => $query->where('store_id', $assignment->store_id),
            ])
            ->whereHas('levels', fn ($query) => $query->where('store_id', $assignment->store_id))
            ->latest()
            ->paginate(20);

        return view('stock.index', [
            'items' => $items,
            'stores' => collect(),
            'selectedStoreId' => $assignment->store_id,
            'backUrl' => $this->backUrl((int) $assignment->store_id),
            'isAdministrator' => false,
            'canManageItems' => $assignment->role === StoreStaff::ROLE_COORDINATOR && $assignment->store?->is_active,
            'dashboard' => $assignment->store
                ? \App\Support\Stores\StockDashboardData::forStore($assignment->store, $request->query('unit'))
                : null,
        ]);
    }

    public function create(Request $request): View
    {
        $assignment = $request->user()->activeStoreAssignment;

        abort_unless(
            $assignment
                && $assignment->role === StoreStaff::ROLE_COORDINATOR
                && $assignment->store?->is_active,
            403
        );

        return view('stock.create', [
            'stores' => collect(),
            'selectedStoreId' => $assignment->store_id,
            'isAdministrator' => false,
            'coordinatorStore' => $assignment->store,
        ]);
    }

    public function store(Request $request, CreateStockItem $action): RedirectResponse
    {
        $assignment = $request->user()->activeStoreAssignment;

        abort_unless(
            $assignment
                && $assignment->role === StoreStaff::ROLE_COORDINATOR
                && $assignment->store?->is_active,
            403
        );

        $store = $assignment->store;

        $action->execute($request->user(), $store, $request->only([
            'description',
            'category',
            'grade',
            'unit',
            'is_raw',
            'quantity',
            'unit_cost',
            'suggested_price',
            'current_market_price',
            'photos',
        ]));

        return redirect()
            ->route('stores.show', $store)
            ->with('success', 'Stock item, opening balance and photos registered successfully.');
    }

    public function edit(Request $request, StockItem $stockItem): View
    {
        $assignment = $request->user()->activeStoreAssignment;

        abort_unless(
            $assignment
                && $assignment->role === StoreStaff::ROLE_COORDINATOR
                && $assignment->store?->is_active
                && (int) $stockItem->store_id === (int) $assignment->store_id,
            403
        );

        $stockItem->load(['store', 'photos']);

        return view('stock.edit', [
            'item' => $stockItem,
            'coordinatorStore' => $assignment->store,
        ]);
    }

    public function update(Request $request, StockItem $stockItem, UpdateStockItem $action): RedirectResponse
    {
        $assignment = $request->user()->activeStoreAssignment;

        abort_unless(
            $assignment
                && $assignment->role === StoreStaff::ROLE_COORDINATOR
                && $assignment->store?->is_active
                && (int) $stockItem->store_id === (int) $assignment->store_id,
            403
        );

        $action->execute($request->user(), $stockItem, $request->only([
            'description',
            'category',
            'grade',
            'suggested_price',
            'current_market_price',
            'photos',
        ]));

        return redirect()
            ->route('stores.show', $assignment->store)
            ->with('success', 'Stock item details updated successfully.');
    }



    /**
     * Display an item and its inventory position at the actor's assigned store.
     */

    /**
     * Add quantity to an existing stock balance without using consignment intake.
     */
    public function storeQuantityAddition(
        Request $request,
        StockItem $stockItem,
        AddStockQuantity $action
    ): RedirectResponse {
        $assignment = $request->user()->activeStoreAssignment;

        abort_unless(
            $assignment
                && in_array($assignment->role, [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT], true)
                && $assignment->store?->is_active
                && (int) $stockItem->store_id === (int) $assignment->store_id,
            403
        );

        $action->execute($request->user(), $stockItem, $request->only([
            'quantity',
            'unit_cost',
            'reason',
        ]));

        return redirect()
            ->route('stock.items.show', $stockItem)
            ->with('success', 'Stock quantity added successfully.');
    }

    public function show(Request $request, StockItem $stockItem): View
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403);

        $assignment = $user->activeStoreAssignment;
        $isAdministrator = $user->hasPermission('stores.manage');

        abort_unless($isAdministrator || $assignment, 403);

        if ($isAdministrator) {
            $requestedStoreId = $request->integer('store_id');

            $levelQuery = StockLevel::query()
                ->where('stock_item_id', $stockItem->id);

            if ($requestedStoreId > 0) {
                $levelQuery->where('store_id', $requestedStoreId);
            } else {
                $levelQuery->orderByRaw(
                    'CASE WHEN store_id = ? THEN 0 ELSE 1 END',
                    [$stockItem->store_id]
                );
            }

            $level = $levelQuery->with('store')->first();

            abort_unless($level && $level->store, 404);

            $contextStore = $level->store;
        } else {
            $contextStore = $assignment->store;

            abort_unless($contextStore && $contextStore->is_active, 403);

            $level = StockLevel::query()
                ->where('stock_item_id', $stockItem->id)
                ->where('store_id', $contextStore->id)
                ->with('store')
                ->first();

            abort_unless($level, 404);
        }

        $stockItem->load([
            'store',
            'creator',
            'photos.uploader',
        ]);

        $movements = $stockItem->movements()
            ->where('store_id', $contextStore->id)
            ->with('actor')
            ->latest()
            ->paginate(30)
            ->withQueryString();

        // Audit information remains available to assigned staff only.
        $audit = null;

        if (
            !$isAdministrator
            && \Illuminate\Support\Facades\Gate::allows(
                'view',
                [\App\Models\StockAudit::class, $contextStore]
            )
        ) {
            $due = app(\App\Support\Stores\StockAuditDue::class)
                ->forItem($contextStore->id, $stockItem->id) ?? [];

            $mix = \Illuminate\Support\Facades\DB::table('stock_movements')
                ->where('store_id', $contextStore->id)
                ->where('stock_item_id', $stockItem->id)
                ->selectRaw('type, SUM(quantity) AS qty')
                ->groupBy('type')
                ->orderByDesc('qty')
                ->pluck('qty', 'type');

            $audit = [
                'due' => (bool) ($due['due'] ?? false),
                'reasons' => $due['reasons'] ?? [],
                'due_on' => $due['due_on'] ?? null,
                'last_date' => $due['last_audit_date'] ?? null,
                'recent' => \App\Models\StockAudit::query()
                    ->current()
                    ->where('store_id', $contextStore->id)
                    ->where('stock_item_id', $stockItem->id)
                    ->with('auditor:id,name')
                    ->latest('id')
                    ->limit(5)
                    ->get(),
                'chart' => $mix->isEmpty() ? null : [
                    'type' => 'bar',
                    'horizontal' => true,
                    'format' => 'quantity',
                    'labels' => $mix->keys()
                        ->map(fn ($type) => \Illuminate\Support\Str::headline($type))
                        ->all(),
                    'datasets' => [[
                        'label' => 'Quantity',
                        'data' => $mix->values()
                            ->map(fn ($quantity) => (float) $quantity)
                            ->all(),
                    ]],
                ],
            ];
        }

        return view('stock.show', [
            'item' => $stockItem,
            'level' => $level->load('store'),
            'movements' => $movements,
            'audit' => $audit,
            'itemCharts' => \App\Support\Stores\StockItemChartData::for($stockItem, $level),
            'canEditItem' => $assignment
                && (int) $assignment->store_id === (int) $contextStore->id
                && $assignment->role === StoreStaff::ROLE_COORDINATOR
                && $contextStore->is_active
                && (int) $stockItem->store_id === (int) $contextStore->id,
            'canAddQuantity' => $assignment
                && (int) $assignment->store_id === (int) $contextStore->id
                && in_array($assignment->role, [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT], true)
                && $contextStore->is_active
                && (int) $stockItem->store_id === (int) $contextStore->id,
        ]);
    }

    /**
     * Stream a private stock photo only to a user assigned to a store holding the item.
     */
    public function showPhoto(
        Request $request,
        StockItem $stockItem,
        StockItemPhoto $photo
    ) {
        $user = $request->user();
        $assignment = $user->activeStoreAssignment;
        $isAdministrator = $user->is_active && $user->hasPermission('stores.manage');

        abort_unless($isAdministrator || $assignment, 403);

        abort_unless(
            (int) $photo->stock_item_id === (int) $stockItem->id,
            404
        );

        $holdsStockQuery = StockLevel::query()
            ->where('stock_item_id', $stockItem->id);

        if (!$isAdministrator) {
            $holdsStockQuery->where('store_id', $assignment->store_id);
        }

        abort_unless($holdsStockQuery->exists(), 404);

        abort_unless(
            Storage::disk('local')->exists($photo->file_path),
            404
        );

        return Storage::disk('local')->response(
            $photo->file_path,
            $photo->original_name,
            [
                'Content-Type' => $photo->mime_type,
                'Content-Disposition' => 'inline; filename="'.addslashes($photo->original_name).'"',
            ]
        );
    }

}
