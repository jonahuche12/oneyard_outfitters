<?php

namespace App\Http\Controllers;

use App\Actions\Stock\DisposeReturnedStock;
use App\Actions\Stock\RecordSaleReturn;
use App\Models\Store;
use App\Models\StoreStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StoreSaleReturnController extends Controller
{
    public function store(Request $request, Store $store, RecordSaleReturn $recordSaleReturn): RedirectResponse
    {
        $this->authorizeOperator($request, $store);

        $recordSaleReturn->execute($request->user(), $store, $request->only([
            'stock_sale_item_id', 'stock_item_id', 'quantity', 'unit_price',
            'customer_name', 'customer_phone', 'condition', 'reason',
            'refund_amount', 'refund_method',
        ]));

        return redirect()->to($this->back($request, $store))->with('success', 'Return recorded successfully.');
    }

    public function dispose(Request $request, Store $store, DisposeReturnedStock $dispose): RedirectResponse
    {
        $this->authorizeOperator($request, $store);

        $dispose->execute(
            $request->user(),
            $store,
            (int) $request->input('stock_item_id'),
            (string) $request->input('quantity'),
            (string) $request->input('mode'),
            (string) $request->input('reason'),
        );

        return redirect()->to($this->back($request, $store))->with('success', 'Returned stock updated.');
    }

    private function back(Request $request, Store $store): string
    {
        $sale = (int) $request->input('_sale');

        return route('stores.sales.index', $store).($sale > 0 ? '#sale-'.$sale : '');
    }

    private function authorizeOperator(Request $request, Store $store): void
    {
        $user = $request->user();

        abort_unless($user && $user->is_active && $store->is_active, 403);
        abort_unless(
            StoreStaff::query()->active()
                ->where('user_id', $user->id)->where('store_id', $store->id)
                ->whereIn('role', [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT])
                ->exists(),
            403
        );
    }
}
