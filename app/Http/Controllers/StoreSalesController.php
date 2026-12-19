<?php

namespace App\Http\Controllers;

use App\Actions\Stock\RecordStockSale;
use App\Actions\Stock\RecordStockSalePayment;
use App\Models\Customer;
use App\Models\StockLevel;
use App\Models\StockSale;
use App\Models\StockSalePayment;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreExpense;
use App\Models\StoreFundAssignment;
use App\Models\Store;
use App\Models\StoreStaff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StoreSalesController extends Controller
{

    public function create(Request $request, Store $store): View
    {
        $this->authorizeStoreOperatorAccess($request, $store);
        $canRecordSales = $this->businessDayIsOpen($store);

        abort_unless(
            $canRecordSales,
            403,
            'Record opening balances before recording sales. Sales are unavailable after the business day is closed.'
        );

        $stockLevels = StockLevel::query()
            ->where('store_id', $store->id)
            ->where('quantity', '>', 0)
            ->with('item')
            ->whereHas('item')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $customers = Customer::query()
            ->where('store_id', $store->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $requestedCustomerId = $request->integer('customer_id');
        $selectedCustomerId = $customers->contains('id', $requestedCustomerId)
            ? $requestedCustomerId
            : null;

        $rewardStatus = $customers->mapWithKeys(function ($customer) {
            $usable = \App\Support\WhatsAppNumber::normalize(
                $customer->whatsapp_number ?: $customer->phone
            ) !== null;

            return [$customer->id => $usable ? 'Eligible for rewards' : 'No usable number: no reward'];
        });

        return view('stores.sales.create', [
            'store' => $store,
            'rewardStatus' => $rewardStatus,
            'stockLevels' => $stockLevels,
            'customers' => $customers,
            'selectedCustomerId' => $selectedCustomerId,
            // Information only: RecordStockSale enforces the credit limit.
            'creditRoom' => app(\App\Support\Stores\StoreCreditCapCalculator::class)->capRoom($store),
        ]);
    }

    public function store(
        Request $request,
        Store $store,
        RecordStockSale $recordStockSale
    ): RedirectResponse {
        $this->authorizeStoreOperatorAccess($request, $store);

        $sale = $recordStockSale->execute(
            $request->user(),
            $store,
            $request->all()
        );

        return redirect()
            ->route('stores.sales.index', $store)
            ->with('success', "Sale {$sale->sale_number} recorded successfully.");
    }

    public function index(Request $request, Store $store): View|Response
    {
        $this->authorizeStoreAccess($request, $store);
        $salesFilters = $this->validatedSalesFilters($request);

        $salesQuery = StockSale::query()
            ->where('store_id', $store->id);
        $this->applySalesDateFilters($salesQuery, $salesFilters);

        $sales = $salesQuery
            ->with([
                'customer',
                'creator',
                'items.stockItem.photos' => fn ($query) => $query->orderBy('id'),
                'payments.receiver',
            ])
            ->withSum('payments', 'amount')
            ->latest('sold_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $returnsApplied = \App\Support\Stores\StoreSaleBalance::appliedBySale($store->id);
        $sales->getCollection()->each(fn ($s) => $s->setAttribute('returns_applied', $returnsApplied[$s->id] ?? 0));

        if ($request->ajax()) {
            return response()
                ->view('stores.sales.partials.results', [
                    'store' => $store,
                    'sales' => $sales,
                    'outstandingOnly' => false,
                    'canRecordPayments' => $this->isStoreOperator($request, $store),
                ])
                ->header('Vary', 'X-Requested-With', false);
        }

        return response()
            ->view('stores.sales.index', [
                'store' => $store,
                'sales' => $sales,
                'outstandingOnly' => false,
                'canRecordSales' => $this->isStoreOperator($request, $store) && $this->businessDayIsOpen($store),
                'canRecordPayments' => $this->isStoreOperator($request, $store),
                'salesDashboard' => $this->salesDashboard($store),
                'salesCharts' => \App\Support\Stores\SalesChartData::forStore($store, $request->integer('chart_days') ?: null),
                'salesProfit' => $request->user()->can('viewProfit', $store)
                    ? \App\Support\Stores\SalesProfitData::forStore($store, $request->integer('chart_days') ?: null)
                    : null,
                'dailyReserve' => $request->user()->can('viewStore', [\App\Models\StoreDailyReserve::class, $store])
                    ? \App\Support\Stores\StoreDailyReserveData::forStore($store)
                    : null,
                'salesFilters' => $salesFilters,
            ])
            ->header('Vary', 'X-Requested-With', false);
    }

    public function outstanding(Request $request, Store $store): View|Response
    {
        $this->authorizeStoreAccess($request, $store);
        $salesFilters = $this->validatedSalesFilters($request);

        $salesQuery = StockSale::query()
            ->where('store_id', $store->id);
        $this->applySalesDateFilters($salesQuery, $salesFilters);

        $sales = $salesQuery
            ->whereRaw(
                'stock_sales.total_amount > (
                    select coalesce(sum(stock_sale_payments.amount), 0)
                    from stock_sale_payments
                    where stock_sale_payments.stock_sale_id = stock_sales.id
                ) + (
                    select coalesce(sum(stock_sale_returns.balance_applied), 0)
                    from stock_sale_returns
                    where stock_sale_returns.stock_sale_id = stock_sales.id
                )'
            )
            ->with([
                'customer',
                'creator',
                'items.stockItem.photos' => fn ($query) => $query->orderBy('id'),
                'payments.receiver',
            ])
            ->withSum('payments', 'amount')
            ->latest('sold_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $returnsApplied = \App\Support\Stores\StoreSaleBalance::appliedBySale($store->id);
        $sales->getCollection()->each(fn ($s) => $s->setAttribute('returns_applied', $returnsApplied[$s->id] ?? 0));

        if ($request->ajax()) {
            return response()
                ->view('stores.sales.partials.results', [
                    'store' => $store,
                    'sales' => $sales,
                    'outstandingOnly' => true,
                    'canRecordPayments' => $this->isStoreOperator($request, $store),
                ])
                ->header('Vary', 'X-Requested-With', false);
        }

        return response()
            ->view('stores.sales.index', [
                'store' => $store,
                'sales' => $sales,
                'outstandingOnly' => true,
                'canRecordSales' => $this->isStoreOperator($request, $store) && $this->businessDayIsOpen($store),
                'canRecordPayments' => $this->isStoreOperator($request, $store),
                'salesDashboard' => $this->salesDashboard($store),
                'salesCharts' => \App\Support\Stores\SalesChartData::forStore($store, $request->integer('chart_days') ?: null),
                'salesProfit' => $request->user()->can('viewProfit', $store)
                    ? \App\Support\Stores\SalesProfitData::forStore($store, $request->integer('chart_days') ?: null)
                    : null,
                'dailyReserve' => $request->user()->can('viewStore', [\App\Models\StoreDailyReserve::class, $store])
                    ? \App\Support\Stores\StoreDailyReserveData::forStore($store)
                    : null,
                'salesFilters' => $salesFilters,
            ])
            ->header('Vary', 'X-Requested-With', false);
    }

    public function outstandingPdf(Request $request, Store $store)
    {
        $this->authorizeStoreAccess($request, $store);
        if ($bad = \App\Support\Pdf\LockedPdf::reject($request)) {
            return $bad;
        }
        $filters = $this->validatedSalesFilters($request);
        $tz = config('stores.timezone', 'Africa/Lagos');
        $report = \App\Support\Stores\StoreOutstandingSalesReport::forStore($store, $filters);

        $label = null;
        if (filled($filters['sales_date'] ?? null)) {
            $label = 'Sales on '.$filters['sales_date'];
        } elseif (filled($filters['sales_from'] ?? null)) {
            $label = 'Sales from '.$filters['sales_from'].' to '.$filters['sales_to'];
        }

        $generated = now($tz);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('stores.sales.pdf.outstanding', [
            'store' => $store, 'report' => $report,
            'generatedAt' => $generated->format('d M Y, h:i A'), 'filterLabel' => $label,
        ])->setPaper('a4', 'landscape');

        return \App\Support\Pdf\LockedPdf::download($pdf, (string) $request->input('pdf_password'), 'outstanding-sales-'.\Illuminate\Support\Str::slug($store->name).'-'.$generated->format('Ymd-His').'.pdf');
    }

    public function salesReportPdf(Request $request, Store $store)
    {
        $this->authorizeStoreAccess($request, $store);
        if ($bad = \App\Support\Pdf\LockedPdf::reject($request)) {
            return $bad;
        }
        $filters = $this->validatedSalesFilters($request);
        $withProfit = \Illuminate\Support\Facades\Gate::forUser($request->user())->allows('viewProfit', $store);
        $report = \App\Support\Stores\StoreSalesReport::forStore($store, $filters, $withProfit);
        $generated = now(config('stores.timezone', 'Africa/Lagos'));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('stores.sales.pdf.sales', [
            'store' => $store, 'report' => $report, 'generatedAt' => $generated->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait');

        return \App\Support\Pdf\LockedPdf::download($pdf, (string) $request->input('pdf_password'), 'sales-report-'.\Illuminate\Support\Str::slug($store->name).'-'.$generated->format('Ymd-His').'.pdf');
    }

    public function salePdf(Request $request, Store $store, StockSale $sale)
    {
        $this->authorizeStoreAccess($request, $store);
        if ($bad = \App\Support\Pdf\LockedPdf::reject($request)) {
            return $bad;
        }
        abort_unless((int) $sale->store_id === (int) $store->id, 404);

        $statement = \App\Support\Stores\StoreSaleStatement::forSale($sale);
        $generated = now(config('stores.timezone', 'Africa/Lagos'));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('stores.sales.pdf.sale', [
            'store' => $store, 's' => $statement, 'generatedAt' => $generated->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait');

        return \App\Support\Pdf\LockedPdf::download($pdf, (string) $request->input('pdf_password'), 'sale-'.\Illuminate\Support\Str::slug($sale->sale_number).'-'.$generated->format('Ymd-His').'.pdf');
    }

    /** Customer-safe receipt for one sale: plain download, no password. Independent of rewards. */
    public function receiptPdf(Request $request, Store $store, StockSale $sale)
    {
        $this->authorizeStoreAccess($request, $store);
        abort_unless((int) $sale->store_id === (int) $store->id, 404);

        $generated = now(config('stores.timezone', 'Africa/Lagos'));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('stores.sales.pdf.receipt', [
            'store' => $store,
            'r' => \App\Support\Stores\SaleReceipt::forSale($sale),
            'generatedAt' => $generated->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait');

        return $pdf
            ->download('receipt-'.\Illuminate\Support\Str::slug($sale->sale_number).'-'.$generated->format('Ymd-His').'.pdf')
            ->header('Cache-Control', 'no-store, private');
    }

    /** Email the customer-safe receipt to the customer (and a copy to the coordinator). Independent of rewards. */
    public function emailReceipt(Request $request, Store $store, StockSale $sale): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeStoreOperatorAccess($request, $store);
        abort_unless((int) $sale->store_id === (int) $store->id, 404);

        $back = route('stores.sales.index', $store).'#sale-'.$sale->id;
        $email = $request->input('email');

        try {
            $sent = app(\App\Actions\Stock\SendSaleReceipt::class)->execute(
                $request->user(),
                $store,
                $sale,
                is_string($email) ? $email : null
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->to($back)
                ->withErrors($e->errors())
                ->withInput($request->only('email'))
                ->with('receipt_dialog', 'receipt-email-'.$sale->id);
        }

        $message = 'Receipt for '.$sale->sale_number.' is being emailed to '.$sent['customer'].'.';

        if ($sent['coordinator']) {
            $message .= ' A copy is going to the store coordinator.';
        }

        return redirect()->to($back)->with('success', $message);
    }

    public function payment(
        Request $request,
        Store $store,
        StockSale $sale,
        RecordStockSalePayment $recordStockSalePayment
    ): RedirectResponse {
        $this->authorizeStoreOperatorAccess($request, $store);

        $recordStockSalePayment->execute(
            $request->user(),
            $store,
            $sale,
            $request->all()
        );

        return redirect()->to(
            route('stores.sales.index', $store).'#sale-'.$sale->id
        )->with('success', 'Sale payment recorded successfully.');
    }

    private function authorizeStoreAccess(Request $request, Store $store): void
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403);

        abort_unless(
            $user->hasPermission('stores.manage')
                || ($store->is_active && $this->isStoreOperator($request, $store)),
            403
        );
    }

    private function authorizeStoreOperatorAccess(Request $request, Store $store): void
    {
        $user = $request->user();

        abort_unless($user && $user->is_active && $store->is_active, 403);
        abort_unless($this->isStoreOperator($request, $store), 403);
    }

    private function isStoreOperator(Request $request, Store $store): bool
    {
        $user = $request->user();

        return $user && $user->is_active && $store->is_active
            && StoreStaff::query()
                ->active()
                ->where('user_id', $user->id)
                ->where('store_id', $store->id)
                ->whereIn('role', [
                    StoreStaff::ROLE_COORDINATOR,
                    StoreStaff::ROLE_ASSISTANT,
                ])
                ->exists();
    }

    private function validatedSalesFilters(Request $request): array
    {
        $filters = $request->validate([
            'sales_date' => ['nullable', 'date_format:Y-m-d'],
            'sales_from' => [
                'nullable',
                'required_with:sales_to',
                'date_format:Y-m-d',
            ],
            'sales_to' => [
                'nullable',
                'required_with:sales_from',
                'date_format:Y-m-d',
                'after_or_equal:sales_from',
            ],
        ]);

        if (
            filled($filters['sales_date'] ?? null)
            && (
                filled($filters['sales_from'] ?? null)
                || filled($filters['sales_to'] ?? null)
            )
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'sales_date' => 'Choose one date or a date range, not both.',
            ]);
        }

        return $filters;
    }

    private function applySalesDateFilters(Builder $query, array $filters): void
    {
        if (filled($filters['sales_date'] ?? null)) {
            $query->whereDate('sold_at', $filters['sales_date']);

            return;
        }

        if (
            filled($filters['sales_from'] ?? null)
            && filled($filters['sales_to'] ?? null)
        ) {
            $from = Carbon::createFromFormat('Y-m-d', $filters['sales_from'])
                ->startOfDay();

            $to = Carbon::createFromFormat('Y-m-d', $filters['sales_to'])
                ->endOfDay();

            $query->whereBetween('sold_at', [$from, $to]);
        }
    }

    private function salesDashboard(Store $store): array
    {
        $today = Carbon::parse(
            \App\Support\Stores\StoreBusinessDay::today(),
            \App\Support\Stores\StoreBusinessDay::timezone()
        );

        // Day boundaries are Lagos days; timestamps are stored in UTC.
        $utc = static fn ($moment) => $moment->copy()->setTimezone('UTC');

        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        $yesterdayStart = $today->copy()->subDay()->startOfDay();
        $yesterdayEnd = $today->copy()->subDay()->endOfDay();

        $sevenDayStart = $today->copy()->subDays(6)->startOfDay();
        $previousSevenDayStart = $today->copy()->subDays(13)->startOfDay();
        $previousSevenDayEnd = $today->copy()->subDays(7)->endOfDay();

        $twentyEightDayStart = $today->copy()->subDays(27)->startOfDay();
        $previousTwentyEightDayStart = $today->copy()->subDays(55)->startOfDay();
        $previousTwentyEightDayEnd = $today->copy()->subDays(28)->endOfDay();

        $money = static function ($amount): string {
            return number_format((float) $amount, 2, '.', '');
        };

        $paymentsReceived = function ($start, $end) use ($store, $utc): string {
            return number_format(
                (float) StockSalePayment::query()
                    ->whereHas(
                        'sale',
                        fn ($query) => $query->where('store_id', $store->id)
                    )
                    ->whereBetween('paid_at', [$utc($start), $utc($end)])
                    ->sum('amount'),
                2,
                '.',
                ''
            );
        };

        $dailyCash = StoreDailyCashRecord::query()
            ->where('store_id', $store->id)
            ->whereDate('business_date', $today->toDateString())
            ->first();

        $openingCash = $dailyCash
            ? $money($dailyCash->opening_cash)
            : '0.00';

        $openingBank = $dailyCash
            ? $money($dailyCash->opening_bank)
            : '0.00';

        $openingBalance = bcadd($openingCash, $openingBank, 2);

        $todaySales = $paymentsReceived($todayStart, $todayEnd);
        $yesterdaySales = $paymentsReceived($yesterdayStart, $yesterdayEnd);

        $lastSevenDaysSales = $paymentsReceived($sevenDayStart, $todayEnd);
        $previousSevenDaysSales = $paymentsReceived(
            $previousSevenDayStart,
            $previousSevenDayEnd
        );

        $lastTwentyEightDaysSales = $paymentsReceived($twentyEightDayStart, $todayEnd);
        $previousTwentyEightDaysSales = $paymentsReceived(
            $previousTwentyEightDayStart,
            $previousTwentyEightDayEnd
        );

        /*
         * Cash is physical cash.
         * POS, transfer and other non-cash payment methods are bank-side.
         * Sales performance continues to use payment amount, not sale value.
         */
        $todaySalesCash = '0.00';
        $todaySalesBank = '0.00';

        if ($dailyCash) {
            $todaySalesCash = $money(
                StockSalePayment::query()
                    ->whereHas(
                        'sale',
                        fn ($query) => $query->where('store_id', $store->id)
                    )
                    ->whereBetween('paid_at', [$utc($todayStart), $utc($todayEnd)])
                    ->where('payment_method', 'cash')
                    ->sum('amount')
            );

            $todaySalesBank = $money(
                StockSalePayment::query()
                    ->whereHas(
                        'sale',
                        fn ($query) => $query->where('store_id', $store->id)
                    )
                    ->whereBetween('paid_at', [$utc($todayStart), $utc($todayEnd)])
                    ->where('payment_method', '<>', 'cash')
                    ->sum('amount')
            );
        }

        $expensesCash = '0.00';
        $expensesBank = '0.00';

        if ($dailyCash) {
            $expensesBaseQuery = StoreExpense::query()
                ->where('store_id', $store->id)
                ->where('store_daily_cash_record_id', $dailyCash->id);

            $expensesCash = $money(
                (clone $expensesBaseQuery)
                    ->where('payment_method', 'cash')
                    ->sum('amount')
            );

            $expensesBank = $money(
                (clone $expensesBaseQuery)
                    ->where('payment_method', '<>', 'cash')
                    ->sum('amount')
            );
        }

        $todayExpenses = bcadd($expensesCash, $expensesBank, 2);

        /*
         * Only confirmed assignments linked to this daily record count.
         *
         * Step 6 already included pre-opening confirmed assignments in the
         * opening balances. Subtract those recorded opening allocations here
         * so they are not counted a second time as intraday receipts.
         *
         * Assignments confirmed after opening are linked by the confirmation
         * action and are counted as intraday funds.
         */
        $intradayFundsCash = '0.00';
        $intradayFundsBank = '0.00';

        if ($dailyCash) {
            $confirmedAssignments = StoreFundAssignment::query()
                ->where('store_id', $store->id)
                ->where('store_daily_cash_record_id', $dailyCash->id)
                ->where('business_date', $today->toDateString())
                ->where('status', StoreFundAssignment::STATUS_CONFIRMED);

            $confirmedCash = $money(
                (clone $confirmedAssignments)->sum('sent_cash')
            );

            $confirmedBank = $money(
                (clone $confirmedAssignments)->sum('sent_bank')
            );

            $assignedOpeningCash = $money(
                $dailyCash->assigned_opening_cash ?? '0.00'
            );

            $assignedOpeningBank = $money(
                $dailyCash->assigned_opening_bank ?? '0.00'
            );

            $intradayFundsCash = bcsub(
                $confirmedCash,
                $assignedOpeningCash,
                2
            );

            $intradayFundsBank = bcsub(
                $confirmedBank,
                $assignedOpeningBank,
                2
            );

            if (bccomp($intradayFundsCash, '0.00', 2) < 0) {
                $intradayFundsCash = '0.00';
            }

            if (bccomp($intradayFundsBank, '0.00', 2) < 0) {
                $intradayFundsBank = '0.00';
            }
        }

        $expectedCash = bcsub(
            bcadd(
                bcadd($openingCash, $intradayFundsCash, 2),
                $todaySalesCash,
                2
            ),
            $expensesCash,
            2
        );

        $expectedBank = bcsub(
            bcadd(
                bcadd($openingBank, $intradayFundsBank, 2),
                $todaySalesBank,
                2
            ),
            $expensesBank,
            2
        );

        $expectedTotal = bcadd($expectedCash, $expectedBank, 2);

        $isClosed = $dailyCash !== null && $dailyCash->closed_by !== null;

        /*
         * A closed day's recorded counts are the actual closing balances.
         * Never recalculate or overwrite those values from later activity.
         */
        $closingCash = $isClosed
            ? $money($dailyCash->closing_cash)
            : null;

        $closingBank = $isClosed
            ? $money($dailyCash->closing_bank)
            : null;

        $closingTotal = $isClosed
            ? bcadd($closingCash, $closingBank, 2)
            : null;

        /*
         * Keep the previous dashboard keys available for any existing
         * consumers. Their definitions remain unchanged.
         */
        $expectedRevenue = bcadd($openingBalance, $todaySales, 2);
        $expectedNetRevenue = bcsub($expectedRevenue, $todayExpenses, 2);

        return [
            'today_sales' => $todaySales,
            'yesterday_sales' => $yesterdaySales,
            'today_sales_change' => bcsub($todaySales, $yesterdaySales, 2),
            'last_7_days_sales' => $lastSevenDaysSales,
            'previous_7_days_sales' => $previousSevenDaysSales,
            'last_7_days_change' => bcsub(
                $lastSevenDaysSales,
                $previousSevenDaysSales,
                2
            ),
            'last_28_days_sales' => $lastTwentyEightDaysSales,
            'previous_28_days_sales' => $previousTwentyEightDaysSales,
            'last_28_days_change' => bcsub(
                $lastTwentyEightDaysSales,
                $previousTwentyEightDaysSales,
                2
            ),

            'opening_balance' => $openingBalance,
            'today_expenses' => $todayExpenses,
            'expected_revenue' => $expectedRevenue,
            'expected_net_revenue' => $expectedNetRevenue,

            'opening_cash' => $openingCash,
            'opening_bank' => $openingBank,
            'intraday_funds_cash' => $intradayFundsCash,
            'intraday_funds_bank' => $intradayFundsBank,
            'today_sales_cash' => $todaySalesCash,
            'today_sales_bank' => $todaySalesBank,
            'expenses_cash' => $expensesCash,
            'expenses_bank' => $expensesBank,
            'expected_cash' => $expectedCash,
            'expected_bank' => $expectedBank,
            'expected_total' => $expectedTotal,

            'is_closed' => $isClosed,
            'closing_cash' => $closingCash,
            'closing_bank' => $closingBank,
            'closing_total' => $closingTotal,
        ];
    }

    private function businessDayIsOpen(Store $store): bool
    {
        return $store->dailyCashRecords()
            ->whereDate('business_date', \App\Support\Stores\StoreBusinessDay::today())
            ->whereNull('closed_by')
            ->exists();
    }
}
