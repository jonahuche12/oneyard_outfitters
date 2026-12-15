<?php

use App\Http\Controllers\QuotationController;
use App\Http\Controllers\QuotationItemController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactNoteController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\ProductSpecificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\PublicOrderController;
use App\Http\Controllers\ProductSpecificationArtifactController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\ProcurementOfferController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffOnboardingController;
use App\Http\Controllers\StockItemController;
use App\Http\Controllers\StockProcessingController;
use App\Http\Controllers\QualityControlController;
use App\Http\Controllers\PublicContactController;
use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/how-it-works', 'how-it-works')->name('how-it-works');
Route::view('/about', 'about')->name('about');
Route::view('/faq', 'faq')->name('faq');
Route::view('/contact', 'contact')->name('contact');

Route::post(
    '/contact',
    [PublicContactController::class, 'store']
)->name('contact.store');

Route::view('/arbitrage', 'arbitrage-interest')->name('arbitrage.interest');

Route::post(
    '/arbitrage/interest',
    [\App\Http\Controllers\PublicArbitrageInterestController::class, 'store']
)->middleware('throttle:5,1')->name('arbitrage.interest.store');


Route::get('/staff/onboarding/{token}', [StaffOnboardingController::class, 'show'])
    ->name('staff.onboarding.show');

Route::post('/staff/onboarding/{token}', [StaffOnboardingController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('staff.onboarding.store');

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');

    Route::resource('staff', StaffController::class)
        ->except(['destroy'])
        ->names('staff')
        ->parameters([
            'staff' => 'user',
        ]);


    Route::post('/staff/{user}/resend-onboarding', [StaffController::class, 'resendOnboarding'])
        ->name('staff.resend-onboarding');

    Route::patch('/staff/{user}/activate', [StaffController::class, 'activate'])
        ->name('staff.activate');

    Route::patch('/staff/{user}/deactivate', [StaffController::class, 'deactivate'])
        ->name('staff.deactivate');

    Route::resource('stores', \App\Http\Controllers\StoreController::class)
        ->except(['destroy']);

    // Store Funds workspace. Legacy GET routes redirect to workspace sections.
    Route::get('/store-fund-requests', [\App\Http\Controllers\StoreFundAssignmentController::class, 'requests'])
        ->name('store-fund-requests.index');

    Route::get('/store-fund-assignments/create', [\App\Http\Controllers\StoreFundAssignmentController::class, 'assign'])
        ->name('store-fund-assignments.create');

    Route::get('/store-fund-assignments', [\App\Http\Controllers\StoreFundAssignmentController::class, 'index'])
        ->name('store-fund-assignments.index');

    Route::get('/stores/{store}/fund-assignments', [\App\Http\Controllers\StoreFundAssignmentController::class, 'storeIndex'])
        ->name('stores.fund-assignments.index');

    Route::post('/stores/{store}/fund-assignments/request', [\App\Http\Controllers\StoreFundAssignmentController::class, 'requestFunds'])
        ->name('stores.fund-assignments.request');

    Route::post('/stores/{store}/fund-assignments/direct', [\App\Http\Controllers\StoreFundAssignmentController::class, 'createDirect'])
        ->name('stores.fund-assignments.direct');

    Route::post('/store-fund-assignments/{assignment}/approve', [\App\Http\Controllers\StoreFundAssignmentController::class, 'approve'])
        ->name('store-fund-assignments.approve');

    Route::post('/store-fund-assignments/{assignment}/reject', [\App\Http\Controllers\StoreFundAssignmentController::class, 'reject'])
        ->name('store-fund-assignments.reject');

    Route::post('/store-fund-assignments/{assignment}/dispatch', [\App\Http\Controllers\StoreFundAssignmentController::class, 'dispatch'])
        ->name('store-fund-assignments.dispatch');

    Route::post('/store-fund-assignments/{assignment}/correct-dispatch', [\App\Http\Controllers\StoreFundAssignmentController::class, 'correctDispatch'])
        ->name('store-fund-assignments.correct-dispatch');

    Route::post('/store-fund-assignments/{assignment}/confirm', [\App\Http\Controllers\StoreFundAssignmentController::class, 'confirm'])
        ->name('store-fund-assignments.confirm');

    Route::patch('/stores/{store}/activate', [\App\Http\Controllers\StoreController::class, 'activate'])
        ->name('stores.activate');

    Route::patch('/stores/{store}/deactivate', [\App\Http\Controllers\StoreController::class, 'deactivate'])
        ->name('stores.deactivate');

    Route::get('/stores/{store}/dashboard', [\App\Http\Controllers\StoreDashboardController::class, 'show'])
        ->name('stores.dashboard');
    Route::post('/stores/{store}/dashboard/pdf', [\App\Http\Controllers\StoreDashboardController::class, 'pdf'])
        ->name('stores.dashboard.pdf');

    Route::get('/stores/{store}/pool', [\App\Http\Controllers\StorePoolController::class, 'show'])
        ->name('stores.pool.show');

    Route::post('/stores/{store}/pool/finalize', [\App\Http\Controllers\StorePoolController::class, 'finalize'])
        ->name('stores.pool.finalize');
    Route::post('/stores/{store}/pool/reserve-spend', [\App\Http\Controllers\StorePoolController::class, 'spendReserve'])
        ->name('stores.pool.reserve.spend');
    Route::post('/stores/{store}/pool/reserve/{reserveEntry}/reverse', [\App\Http\Controllers\StorePoolController::class, 'reverseReserve'])
        ->name('stores.pool.reserve.reverse');

    Route::get('/stores/{store}/credit', [\App\Http\Controllers\StoreCreditController::class, 'index'])
        ->name('stores.credit.index');
    Route::post('/stores/{store}/credit', [\App\Http\Controllers\StoreCreditController::class, 'store'])
        ->name('stores.credit.store');
    Route::post('/stores/{store}/credit/{offer}/resend', [\App\Http\Controllers\StoreCreditController::class, 'resend'])
        ->name('stores.credit.resend');
    Route::post('/stores/{store}/credit/{offer}/cancel', [\App\Http\Controllers\StoreCreditController::class, 'cancel'])
        ->name('stores.credit.cancel');
    Route::post('/stores/{store}/credit/{offer}/repay', [\App\Http\Controllers\StoreCreditController::class, 'repay'])
        ->name('stores.credit.repay');
    Route::post('/stores/{store}/credit/{offer}/top-up', [\App\Http\Controllers\StoreCreditController::class, 'topUp'])
        ->name('stores.credit.top-up');

    Route::get('/stores/{store}/debts', [\App\Http\Controllers\StoreDebtController::class, 'index'])->name('stores.debts.index');
    Route::post('/stores/{store}/debts', [\App\Http\Controllers\StoreDebtController::class, 'store'])->name('stores.debts.store');
    Route::post('/stores/{store}/debts/{debt}/pay', [\App\Http\Controllers\StoreDebtController::class, 'pay'])->name('stores.debts.pay');
    Route::post('/stores/{store}/debts/{debt}/cancel', [\App\Http\Controllers\StoreDebtController::class, 'cancel'])->name('stores.debts.cancel');
    Route::post('/stores/{store}/debts/{debt}/add', [\App\Http\Controllers\StoreDebtController::class, 'addAmount'])->name('stores.debts.add');
    Route::get('/stores/{store}/debts/{debt}/payments/{payment}/receipt', [\App\Http\Controllers\StoreDebtController::class, 'receipt'])->name('stores.debts.receipt');
    Route::get('/stores/{store}/audits', [\App\Http\Controllers\StockAuditController::class, 'index'])->name('stores.audits.index');
    Route::post('/stores/{store}/audits/{stockItem}', [\App\Http\Controllers\StockAuditController::class, 'store'])->name('stores.audits.store');
    Route::post('/stores/{store}/audits/{audit}/redo', [\App\Http\Controllers\StockAuditController::class, 'redo'])->name('stores.audits.redo');
    Route::get('/stock-audits', [\App\Http\Controllers\StockAuditOverviewController::class, 'index'])->name('stock-audits.index');

    Route::get('/store-credit', [\App\Http\Controllers\StoreCreditAdminController::class, 'index'])->name('store-credit.manage.index');
    Route::post('/store-credit/{offer}/approve', [\App\Http\Controllers\StoreCreditAdminController::class, 'approve'])->name('store-credit.manage.approve');
    Route::post('/store-credit/{offer}/reject', [\App\Http\Controllers\StoreCreditAdminController::class, 'reject'])->name('store-credit.manage.reject');
    Route::post('/store-credit/{offer}/dispatch', [\App\Http\Controllers\StoreCreditAdminController::class, 'dispatchOffer'])->name('store-credit.manage.dispatch');
    Route::get('/store-credit/{offer}/receipt', [\App\Http\Controllers\StoreCreditAdminController::class, 'receipt'])->name('store-credit.manage.receipt');
    Route::get('/store-credit/{offer}', [\App\Http\Controllers\StoreCreditAdminController::class, 'show'])->name('store-credit.manage.show');
    Route::get('/rewards', [\App\Http\Controllers\RewardAdminController::class, 'index'])->name('rewards.manage.index');
    Route::get('/rewards/report', [\App\Http\Controllers\RewardReportController::class, 'index'])->name('rewards.manage.report');
    Route::get('/rewards/{reward}', [\App\Http\Controllers\RewardAdminController::class, 'show'])->whereNumber('reward')->name('rewards.manage.show');
    Route::post('/rewards/{reward}/reviewed', [\App\Http\Controllers\RewardAdminController::class, 'markReviewed'])->whereNumber('reward')->middleware('throttle:10,1')->name('rewards.manage.reviewed');
    Route::post('/rewards/{reward}/retry', [\App\Http\Controllers\RewardAdminController::class, 'retry'])->whereNumber('reward')->middleware('throttle:10,1')->name('rewards.manage.retry');
    Route::post('/rewards/{reward}/resend', [\App\Http\Controllers\RewardAdminController::class, 'resendLink'])->whereNumber('reward')->middleware('throttle:10,1')->name('rewards.manage.resend');
    Route::post('/rewards/switch', [\App\Http\Controllers\RewardAdminController::class, 'switchFeature'])->middleware('throttle:10,1')->name('rewards.manage.switch');
    Route::get('/rewards/tiers', [\App\Http\Controllers\RewardTierController::class, 'index'])->name('rewards.tiers.index');
    Route::post('/rewards/tiers', [\App\Http\Controllers\RewardTierController::class, 'store'])->middleware('throttle:20,1')->name('rewards.tiers.store');
    Route::patch('/rewards/tiers/{tier}', [\App\Http\Controllers\RewardTierController::class, 'update'])->whereNumber('tier')->middleware('throttle:20,1')->name('rewards.tiers.update');
    Route::get('/my-store/credit', [\App\Http\Controllers\StoreCreditController::class, 'mine'])->name('my-store.credit');
    Route::get('/my-store/audits', [\App\Http\Controllers\StockAuditController::class, 'mine'])->name('my-store.audits');

Route::get('/my-store', [\App\Http\Controllers\StoreController::class, 'mine'])
        ->name('my-store');

    Route::post('/stores/{store}/daily-cash/open', [\App\Http\Controllers\StoreDailyCashController::class, 'open'])
        ->name('stores.daily-cash.open');

    Route::post('/stores/{store}/daily-cash/{record}/close', [\App\Http\Controllers\StoreDailyCashController::class, 'closePast'])
        ->name('stores.daily-cash.close-past');

    Route::post('/stores/{store}/daily-cash/close', [\App\Http\Controllers\StoreDailyCashController::class, 'close'])
        ->name('stores.daily-cash.close');

    Route::post('/stores/{store}/daily-cash/{record}/reopen', [\App\Http\Controllers\StoreDailyCashController::class, 'reopen'])
        ->name('stores.daily-cash.reopen');

    Route::prefix('stores/{store}/sales')->name('stores.sales.')->group(function () {
        Route::get('/', [\App\Http\Controllers\StoreSalesController::class, 'index'])
            ->name('index');
        Route::get('/create', [\App\Http\Controllers\StoreSalesController::class, 'create'])
            ->name('create');
        Route::post('/', [\App\Http\Controllers\StoreSalesController::class, 'store'])
            ->name('store');
        Route::post('/{sale}/payments', [\App\Http\Controllers\StoreSalesController::class, 'payment'])
            ->name('payments.store');
        Route::get('/outstanding', [\App\Http\Controllers\StoreSalesController::class, 'outstanding'])
            ->name('outstanding');
        Route::post('/outstanding/pdf', [\App\Http\Controllers\StoreSalesController::class, 'outstandingPdf'])
            ->name('outstanding.pdf');
        Route::post('/report/pdf', [\App\Http\Controllers\StoreSalesController::class, 'salesReportPdf'])
            ->name('report.pdf');
        Route::post('/{sale}/pdf', [\App\Http\Controllers\StoreSalesController::class, 'salePdf'])
            ->whereNumber('sale')->name('sale.pdf');
        Route::get('/{sale}/receipt', [\App\Http\Controllers\StoreSalesController::class, 'receiptPdf'])
            ->whereNumber('sale')->name('sale.receipt');
        Route::post('/{sale}/receipt/email', [\App\Http\Controllers\StoreSalesController::class, 'emailReceipt'])
            ->whereNumber('sale')->middleware('throttle:10,1')->name('sale.receipt.email');
        Route::post('/returns', [\App\Http\Controllers\StoreSaleReturnController::class, 'store'])
            ->name('returns.store');
        Route::post('/returns/dispose', [\App\Http\Controllers\StoreSaleReturnController::class, 'dispose'])
            ->name('returns.dispose');
    });

    Route::prefix('stores/{store}/expenses')->name('stores.expenses.')->group(function () {
    Route::get('/', [\App\Http\Controllers\StoreExpensesController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\StoreExpensesController::class, 'store'])->name('store');
    Route::patch('/{expense}', [\App\Http\Controllers\StoreExpensesController::class, 'update'])->name('update');
});

Route::prefix('stores/{store}/remittances')->name('stores.remittances.')->group(function () {
    Route::get('/', [\App\Http\Controllers\StoreRemittanceController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\StoreRemittanceController::class, 'store'])->name('store');
});

Route::get('/store-remittances', [\App\Http\Controllers\StoreRemittanceController::class, 'queue'])
    ->name('store-remittances.index');

Route::middleware('auth')->group(function () {
    Route::get('/store-reserves', [\App\Http\Controllers\StoreDailyReserveController::class, 'index'])
        ->name('store-reserves.index');
    Route::post('/store-reserves/{reserve}/confirm', [\App\Http\Controllers\StoreDailyReserveController::class, 'confirm'])
        ->name('store-reserves.confirm');
});
Route::post('/store-remittances/{remittance}/confirm', [\App\Http\Controllers\StoreRemittanceController::class, 'confirm'])
    ->name('store-remittances.confirm');
Route::post('/store-remittances/{remittance}/reject', [\App\Http\Controllers\StoreRemittanceController::class, 'reject'])
    ->name('store-remittances.reject');

Route::get('/stores/{store}/remittances/manage',
    [\App\Http\Controllers\StoreRemittancePageController::class, 'manage'])
    ->name('stores.remittances.manage');

Route::get('/store-remittances/review',
    [\App\Http\Controllers\StoreRemittancePageController::class, 'review'])
    ->name('store-remittances.review');


Route::prefix('stores/{store}/customers')->name('stores.customers.')->group(function () {
        Route::get('/', [\App\Http\Controllers\StoreCustomersController::class, 'index'])
            ->name('index');
        Route::get('/create', [\App\Http\Controllers\StoreCustomersController::class, 'create'])
            ->name('create');
        Route::post('/', [\App\Http\Controllers\StoreCustomersController::class, 'store'])
            ->name('store');
        Route::get('/{customer}/edit', [\App\Http\Controllers\StoreCustomersController::class, 'edit'])
            ->whereNumber('customer')->name('edit');
        Route::put('/{customer}', [\App\Http\Controllers\StoreCustomersController::class, 'update'])
            ->whereNumber('customer')->name('update');
    });

    Route::post('/stores/{store}/staff', [\App\Http\Controllers\StoreStaffController::class, 'assign'])
        ->name('stores.staff.assign');

    Route::post('/stores/{store}/staff/{assignment}/move', [\App\Http\Controllers\StoreStaffController::class, 'move'])
        ->name('stores.staff.move');

    Route::post('/stores/{store}/staff/{assignment}/end', [\App\Http\Controllers\StoreStaffController::class, 'end'])
        ->name('stores.staff.end');

    Route::resource('leads', LeadController::class)
        ->except(['destroy']);

    Route::delete(
        '/leads/{lead}',
        [LeadController::class, 'destroy']
    )->name('leads.destroy');

    Route::patch(
        '/leads/{lead}/assign',
        [LeadController::class, 'assign']
    )->name('leads.assign');

    Route::post(
        '/leads/{lead}/convert',
        [LeadController::class, 'convert']
    )->name('leads.convert');

    Route::resource('organizations', OrganizationController::class)
        ->except(['destroy']);

    Route::patch(
        '/organizations/{organization}/activate',
        [OrganizationController::class, 'activate']
    )->name('organizations.activate');

    Route::patch(
        '/organizations/{organization}/deactivate',
        [OrganizationController::class, 'deactivate']
    )->name('organizations.deactivate');


    Route::get(
        '/organizations/{organization}/export-intelligence',
        [OrganizationController::class, 'exportIntelligenceData']
    )->name('organizations.export-intelligence');

    Route::get(
        '/organizations/{organization}/quotations',
        [OrganizationController::class, 'quotations']
    )->name('organizations.quotations');


    Route::resource('contacts', ContactController::class)
        ->except(['destroy'])
        ->names('contacts');

    Route::resource('assessments', AssessmentController::class)
        ->except(['destroy'])
        ->names('assessments');

    Route::resource('follow-ups', FollowUpController::class)
        ->except(['destroy'])
        ->names('follow-ups');

    Route::resource(
        'product-specifications',
        ProductSpecificationController::class
    )->except(['destroy']);

    Route::post(
        '/product-specifications/{productSpecification}/artifacts',
        [ProductSpecificationArtifactController::class, 'store']
    )->name('product-specification-artifacts.store');

    Route::get(
        '/product-specification-artifacts/{productSpecificationArtifact}/preview',
        [ProductSpecificationArtifactController::class, 'preview']
    )->name('product-specification-artifacts.preview');

    Route::get(
        '/product-specification-artifacts/{productSpecificationArtifact}/download',
        [ProductSpecificationArtifactController::class, 'download']
    )->name('product-specification-artifacts.download');

    Route::delete(
        '/product-specification-artifacts/{productSpecificationArtifact}',
        [ProductSpecificationArtifactController::class, 'destroy']
    )->name('product-specification-artifacts.destroy');

    Route::delete(
        '/contacts/{contact}',
        [ContactController::class, 'destroy']
    )->name('contacts.destroy');

    Route::patch(
        '/contacts/{contact}/activate',
        [ContactController::class, 'activate']
    )->name('contacts.activate');

    Route::patch(
        '/contacts/{contact}/deactivate',
        [ContactController::class, 'deactivate']
    )->name('contacts.deactivate');

    Route::get(
        '/contacts/{contact}/notes/create',
        [ContactNoteController::class, 'create']
    )->name('contact-notes.create');

    Route::post(
        '/contacts/{contact}/notes',
        [ContactNoteController::class, 'store']
    )->name('contact-notes.store');

    Route::get(
        '/contact-notes/{contactNote}/edit',
        [ContactNoteController::class, 'edit']
    )->name('contact-notes.edit');

    Route::put(
        '/contact-notes/{contactNote}',
        [ContactNoteController::class, 'update']
    )->name('contact-notes.update');

    Route::delete(
        '/contact-notes/{contactNote}',
        [ContactNoteController::class, 'destroy']
    )->name('contact-notes.destroy');

    Route::resource('quotations', QuotationController::class)
        ->except(['destroy']);

    Route::get(
        '/quotations/organization-options/{organization}',
        [QuotationController::class, 'organizationOptions']
    )->name('quotations.organization-options');

    Route::post(
        '/quotations/{quotation}/send-to-contacts',
        [QuotationController::class, 'sendToContacts']
    )->name('quotations.send-to-contacts');

    Route::post(
        '/quotations/{quotation}/send',
        [QuotationController::class, 'send']
    )->name('quotations.send');

    Route::post(
        '/quotations/{quotation}/cancel',
        [QuotationController::class, 'cancel']
    )->name('quotations.cancel');

    Route::get(
    '/procurements/{procurement}/attachments/{attachment}',
    [ProcurementController::class, 'showAttachment']
)->name('procurements.attachments.show');

    Route::get(
        '/procurements/{procurement}/offers/create',
        [ProcurementOfferController::class, 'create']
    )->name('procurements.offers.create');

    Route::post(
        '/procurements/{procurement}/offers',
        [ProcurementOfferController::class, 'store']
    )->name('procurements.offers.store');

    Route::get(
        '/procurement-offers/{offer}',
        [ProcurementOfferController::class, 'show']
    )->name('procurements.offers.show');

    Route::get(
        '/procurement-offers/{offer}/edit',
        [ProcurementOfferController::class, 'edit']
    )->name('procurements.offers.edit');

    Route::put(
        '/procurement-offers/{offer}',
        [ProcurementOfferController::class, 'update']
    )->name('procurements.offers.update');

    Route::post(
        '/procurement-offers/{offer}/withdraw',
        [ProcurementOfferController::class, 'withdraw']
    )->name('procurements.offers.withdraw');

    Route::post(
        '/procurement-offers/{offer}/accept',
        [ProcurementOfferController::class, 'accept']
    )->name('procurements.offers.accept');

    Route::post(
        '/procurement-offers/{offer}/reject',
        [ProcurementOfferController::class, 'reject']
    )->name('procurements.offers.reject');

    Route::post(
        '/procurement-offers/{offer}/deliver',
        [ProcurementOfferController::class, 'deliver']
    )->name('procurements.offers.deliver');

Route::resource('procurements', ProcurementController::class)
        ->except(['destroy']);

    Route::get(
        '/orders/{order}/procurements/create',
        [ProcurementController::class, 'createForOrder']
    )->name('orders.procurements.create');

    Route::post(
        '/orders/{order}/procurements',
        [ProcurementController::class, 'storeForOrder']
    )->name('orders.procurements.store');

    Route::post(
        '/orders/{order}/production/correction',
        [OrderController::class, 'returnToProductionForCorrection']
    )->name('orders.production.correction');
Route::post(
    '/orders/{order}/production/correction/resubmit-quality-control',
    [OrderController::class, 'resubmitCorrectionToQualityControl']
)->name('orders.production.correction.resubmit-quality-control');

    
Route::get('deliveries', [DeliveryController::class, 'index'])
    ->name('deliveries.index');

Route::get('deliveries/{delivery}', [DeliveryController::class, 'show'])
    ->name('deliveries.show');

Route::post(
    'orders/{order}/delivery',
    [DeliveryController::class, 'store']
)->name('orders.delivery.store');

Route::post(
    'deliveries/{delivery}/confirm',
    [DeliveryController::class, 'confirm']
)->name('deliveries.confirm');

Route::post(
    'deliveries/{delivery}/activation-invitations',
    [DeliveryController::class, 'sendActivationInvitations']
)->name('deliveries.activation-invitations.store');


Route::post(
    'deliveries/{delivery}/offline-payment/claim',
    [DeliveryController::class, 'claimOfflinePayment']
)->name('deliveries.offline-payment.claim');

Route::post(
    'deliveries/{delivery}/offline-payment/confirm',
    [DeliveryController::class, 'confirmOfflinePayment']
)->name('deliveries.offline-payment.confirm');

Route::post(
    'deliveries/{delivery}/offline-payment/reject',
    [DeliveryController::class, 'rejectOfflinePayment']
)->name('deliveries.offline-payment.reject');

Route::resource('orders', OrderController::class)
        ->only(['index', 'show', 'edit', 'update']);

    Route::post(
        '/orders/{order}/approve',
        [OrderController::class, 'approve']
    )->name('orders.approve');

    Route::post(
        '/orders/{order}/resend-approval',
        [OrderController::class, 'resendApproval']
    )->name('orders.resend-approval');

    Route::post(
        '/orders/{order}/assign-coordinator',
        [OrderController::class, 'assignCoordinator']
    )->name('orders.assign-coordinator');

    Route::post(
        '/orders/{order}/items/{item}/measurement-eligibility',
        [OrderController::class, 'decideMeasurementEligibility']
    )->name('orders.items.measurement-eligibility');

    Route::post(
        '/orders/{order}/measurement-links',
        [\App\Http\Controllers\MeasurementLinkController::class, 'store']
    )->name('orders.measurement-links.store');

    Route::post(
        '/orders/{order}/measurement-links/{link}/revoke',
        [\App\Http\Controllers\MeasurementLinkController::class, 'revoke']
    )->name('orders.measurement-links.revoke');

    Route::post(
        '/orders/{order}/measurement-submissions/{submission}/accept',
        [\App\Http\Controllers\MeasurementReviewController::class, 'accept']
    )->name('orders.measurements.accept');

    Route::post(
        '/orders/{order}/measurement-submissions/{submission}/correction',
        [\App\Http\Controllers\MeasurementReviewController::class, 'requestCorrection']
    )->name('orders.measurements.correction');

    Route::post(
        '/orders/{order}/production-plan',
        [OrderController::class, 'createProductionPlan']
    )->name('orders.production-plan.store');

    Route::post(
        '/orders/{order}/production-plan/confirm-complete',
        [OrderController::class, 'confirmProductionComplete']
    )->name('orders.production-plan.confirm-complete');

    Route::post(
        '/quotations/{quotation}/items',
        [QuotationItemController::class, 'store']
    )->name('quotation-items.store');

    Route::patch(
        '/quotations/{quotation}/items/{item}',
        [QuotationItemController::class, 'update']
    )->name('quotation-items.update');

    Route::delete(
        '/quotations/{quotation}/items/{item}',
        [QuotationItemController::class, 'destroy']
    )->name('quotation-items.destroy');
    Route::prefix('stock')->name('stock.')->group(function () {
        Route::get('/', [StockItemController::class, 'index'])->name('index');
        Route::get('/items/create', [StockItemController::class, 'create'])->name('items.create');
        Route::get('/items/{stockItem}', [StockItemController::class, 'show'])->name('items.show');
        Route::get('/items/{stockItem}/photos/{photo}', [StockItemController::class, 'showPhoto'])->name('items.photos.show');
        Route::post('/items', [StockItemController::class, 'store'])->name('items.store');
        Route::get('/items/{stockItem}/edit', [StockItemController::class, 'edit'])->name('items.edit');
        Route::put('/items/{stockItem}', [StockItemController::class, 'update'])->name('items.update');
    Route::post('/items/{stockItem}/quantity-additions', [StockItemController::class, 'storeQuantityAddition'])
        ->name('items.quantity-additions.store');
        Route::get('/processings/create', [StockProcessingController::class, 'create'])
            ->name('processings.create');
        Route::post('/processings', [StockProcessingController::class, 'store'])
            ->name('processings.store');
        Route::get('/processings/{processing}', [StockProcessingController::class, 'show'])
            ->name('processings.show');
    });
});

Route::get(
    '/public/orders/{token}',
    [PublicOrderController::class, 'show']
)->name('public.orders.show');

Route::get(
    '/public/deliveries/activate/{token}',
    [\App\Http\Controllers\PublicDeliveryActivationController::class, 'show']
)->name('public.deliveries.activate');

Route::post(
    '/public/deliveries/activate/{token}',
    [\App\Http\Controllers\PublicDeliveryActivationController::class, 'activate']
)->name('public.deliveries.activate.store');


Route::post(
    '/public/deliveries/pay-now/{token}',
    [\App\Http\Controllers\PublicDeliveryActivationController::class, 'payNow']
)->name('public.deliveries.pay-now');

Route::get(
    '/public/deliveries/payment/callback/{token}',
    [\App\Http\Controllers\PublicDeliveryActivationController::class, 'paymentCallback']
)->name('public.deliveries.payment.callback');

Route::get(
    '/public/quotations/{token}',
    [\App\Http\Controllers\Public\QuotationController::class, 'show']
)->name('public.quotations.show');

Route::post(
    '/public/quotations/{token}/accept',
    [\App\Http\Controllers\Public\QuotationController::class, 'accept']
)->name('public.quotations.accept');

Route::get(
    '/public/quotations/{token}/payment/callback',
    [\App\Http\Controllers\Public\QuotationController::class, 'paymentCallback']
)->name('public.quotations.payment.callback');

Route::post(
    '/public/quotations/{token}/reject',
    [\App\Http\Controllers\Public\QuotationController::class, 'reject']
)->name('public.quotations.reject');


Route::post(
    '/orders/{order}/production-plan/activities/{activity}/start',
    [OrderController::class, 'startProductionActivity']
)->name('orders.production-plan.activities.start');

Route::post(
    '/orders/{order}/production-plan/activities/{activity}/complete',
    [OrderController::class, 'completeProductionActivity']
)->name('orders.production-plan.activities.complete');

Route::post(
    '/orders/{order}/production-plan/activities/{activity}/unmark',
    [OrderController::class, 'unmarkProductionActivity']
)->name('orders.production-plan.activities.unmark');


Route::middleware('auth')->prefix('quality-control')->name('quality-control.')->group(function (): void {
    Route::get('/', [QualityControlController::class, 'index'])
        ->name('index');

    Route::post('/orders/{order}/start', [QualityControlController::class, 'start'])
        ->name('start');

    Route::get('/inspections/{inspection}', [QualityControlController::class, 'show'])
        ->name('show');

    Route::post('/inspections/{inspection}/complete', [QualityControlController::class, 'complete'])
        ->name('complete');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('wallet', [\App\Http\Controllers\WalletController::class, 'index'])
        ->name('wallet.index');
});

Route::middleware(['auth', 'active'])->prefix('earnings')->name('earnings.')->group(function () {
    Route::get('pools', [\App\Http\Controllers\EarningsPoolController::class, 'index'])
        ->name('pools.index');
    Route::get('pools/{pool}', [\App\Http\Controllers\EarningsPoolController::class, 'show'])
        ->name('pools.show');
});

Route::middleware(['auth', 'active'])->prefix('earnings')->name('earnings.')->group(function () {
    Route::post('pools/{pool}/refresh-contributions', [\App\Http\Controllers\EarningsPoolController::class, 'refreshContributions'])
        ->name('pools.refresh-contributions');
});

Route::middleware(['auth', 'active'])->prefix('earnings')->name('earnings.')->group(function () {
    Route::post('pools/{pool}/contributions', [\App\Http\Controllers\EarningsPoolController::class, 'storeContribution'])
        ->name('pools.contributions.store');
    Route::post('pools/{pool}/finalize', [\App\Http\Controllers\EarningsPoolController::class, 'finalize'])
        ->name('pools.finalize');
});

Route::middleware(['auth', 'active'])->prefix('earnings')->name('earnings.')->group(function () {
    Route::post('pools/{pool}/contributions/{contribution}/void', [\App\Http\Controllers\EarningsPoolController::class, 'voidContribution'])
        ->name('pools.contributions.void');
});

Route::middleware(['auth', 'active'])->prefix('earnings')->name('earnings.')->group(function () {
    Route::get('wallets', [\App\Http\Controllers\StaffWalletAdminController::class, 'index'])->name('wallets.index');
    Route::get('wallets/{user}', [\App\Http\Controllers\StaffWalletAdminController::class, 'show'])->name('wallets.show');
    Route::post('wallets/{user}/adjust', [\App\Http\Controllers\StaffWalletAdminController::class, 'adjust'])->name('wallets.adjust');
    Route::post('wallets/{user}/entries/{entry}/reverse', [\App\Http\Controllers\StaffWalletAdminController::class, 'reverse'])->name('wallets.reverse');
});

Route::middleware(['auth', 'active'])->prefix('earnings')->name('earnings.')->group(function () {
    Route::get('withdrawals', [\App\Http\Controllers\StaffWithdrawalManagementController::class, 'index'])
        ->name('withdrawals.index');
    Route::post('withdrawals/{withdrawal}/approve', [\App\Http\Controllers\StaffWithdrawalManagementController::class, 'approve'])
        ->name('withdrawals.approve');
    Route::post('withdrawals/{withdrawal}/reject', [\App\Http\Controllers\StaffWithdrawalManagementController::class, 'reject'])
        ->name('withdrawals.reject');
    Route::post('withdrawals/{withdrawal}/paid', [\App\Http\Controllers\StaffWithdrawalManagementController::class, 'markPaid'])
        ->name('withdrawals.paid');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('wallet/payout-account', [\App\Http\Controllers\PayoutAccountController::class, 'show'])
        ->name('wallet.payout-account');
    Route::post('wallet/payout-account', [\App\Http\Controllers\PayoutAccountController::class, 'store'])
        ->name('wallet.payout-account.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('wallet/withdrawals', [\App\Http\Controllers\WithdrawalController::class, 'index'])
        ->name('wallet.withdrawals');
    Route::post('wallet/withdrawals', [\App\Http\Controllers\WithdrawalController::class, 'store'])
        ->name('wallet.withdrawals.store');
    Route::post('wallet/withdrawals/confirm', [\App\Http\Controllers\WithdrawalController::class, 'confirm'])
        ->name('wallet.withdrawals.confirm');
    Route::post('wallet/withdrawals/{withdrawal}/cancel', [\App\Http\Controllers\WithdrawalController::class, 'cancel'])
        ->name('wallet.withdrawals.cancel');
});

// One-time reward claim (no login). The token is looked up by its hash.
Route::get('/rewards/claim/{token}', [\App\Http\Controllers\PublicRewardClaimController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:30,1')
    ->name('rewards.claim.show');
Route::post('/rewards/claim/{token}', [\App\Http\Controllers\PublicRewardClaimController::class, 'store'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:5,1')
    ->name('rewards.claim.store');
Route::get('/rewards/status/{reward}', [\App\Http\Controllers\PublicRewardClaimController::class, 'status'])
    ->whereNumber('reward')
    ->middleware(['signed', 'throttle:60,1'])
    ->name('rewards.claim.status');

// Signed, read-only customer receipt (no login). The signature covers the sale id.
Route::get('/receipts/{sale}', [\App\Http\Controllers\PublicReceiptController::class, 'show'])
    ->whereNumber('sale')
    ->middleware(['signed', 'throttle:30,1'])
    ->name('receipts.show');

// Public measurement page (read-only for now).
Route::get('/measurements/{token}', [\App\Http\Controllers\PublicMeasurementController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('measurements.public.show');

Route::post('/measurements/{token}', [\App\Http\Controllers\PublicMeasurementController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('measurements.public.store');

Route::post('/measurements/{token}/items/{item}/people', [\App\Http\Controllers\PublicMeasurementController::class, 'savePerson'])
    ->whereNumber('item')
    ->middleware('throttle:30,1')
    ->name('measurements.public.people.store');

Route::put('/measurements/{token}/items/{item}/people/{position}', [\App\Http\Controllers\PublicMeasurementController::class, 'updatePerson'])
    ->whereNumber('item')
    ->whereNumber('position')
    ->middleware('throttle:30,1')
    ->name('measurements.public.people.update');

Route::delete('/measurements/{token}/items/{item}/people/{position}', [\App\Http\Controllers\PublicMeasurementController::class, 'removePerson'])
    ->whereNumber('item')
    ->whereNumber('position')
    ->middleware('throttle:30,1')
    ->name('measurements.public.people.destroy');

Route::post('/measurements/{token}/items/{item}/sizes', [\App\Http\Controllers\PublicMeasurementController::class, 'saveSizes'])
    ->whereNumber('item')
    ->middleware('throttle:20,1')
    ->name('measurements.public.sizes.store');

Route::post('/measurements/{token}/items/{item}/upload', [\App\Http\Controllers\PublicMeasurementController::class, 'uploadSpreadsheet'])
    ->whereNumber('item')
    ->middleware('throttle:5,1')
    ->name('measurements.public.upload');

Route::get('/measurements/{token}/items/{item}/template', [\App\Http\Controllers\PublicMeasurementController::class, 'template'])
    ->whereNumber('item')
    ->middleware('throttle:20,1')
    ->name('measurements.public.template');

// Stock consignment dispatch and receipt.
Route::middleware(['auth', 'active'])->prefix('stock')->name('stock.')->group(function () {
    Route::get('/consignments/create', [\App\Http\Controllers\StockConsignmentController::class, 'create'])->name('consignments.create');
    Route::post('/consignments', [\App\Http\Controllers\StockConsignmentController::class, 'store'])->name('consignments.store');
    Route::get('/consignments/{consignment}', [\App\Http\Controllers\StockConsignmentController::class, 'show'])->name('consignments.show');
    Route::post('/consignments/{consignment}/discrepancies/{discrepancy}/confirm', [\App\Http\Controllers\StockConsignmentDiscrepancyController::class, 'confirm'])->name('consignments.discrepancies.confirm');
});

Route::middleware(['auth', 'active'])->prefix('stock')->name('stock.')->group(function () {
    Route::get('/consignments/{consignment}/acknowledgements/create', [\App\Http\Controllers\StockConsignmentAcknowledgementController::class, 'create'])->name('consignments.acknowledgements.create');
    Route::get('/consignments/{consignment}/returns/create', [\App\Http\Controllers\StockConsignmentReturnController::class, 'create'])->name('consignments.returns.create');
    Route::post('/consignments/{consignment}/returns', [\App\Http\Controllers\StockConsignmentReturnController::class, 'store'])->name('consignments.returns.store');
    Route::get('/consignment-returns/{stockReturn}/receive', [\App\Http\Controllers\StockConsignmentReturnController::class, 'receive'])->name('consignments.returns.receive');
    Route::post('/consignment-returns/{stockReturn}/confirm', [\App\Http\Controllers\StockConsignmentReturnController::class, 'confirmReceipt'])->name('consignments.returns.confirm');
    Route::post('/consignments/{consignment}/acknowledgements', [\App\Http\Controllers\StockConsignmentAcknowledgementController::class, 'store'])->name('consignments.acknowledgements.store');
});

Route::view('/credit-offers/terms', 'store-credit.terms')->name('store-credit.terms');

Route::get('/credit-offers/{token}', [\App\Http\Controllers\PublicStoreCreditOfferController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('store-credit.public.show');
Route::post('/credit-offers/{token}', [\App\Http\Controllers\PublicStoreCreditOfferController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('store-credit.public.submit');


Route::middleware(['auth', 'active'])->prefix('arbitrage')->name('arbitrage.')->group(function () {
    Route::get('partner', [\App\Http\Controllers\ArbitragePartnerController::class, 'show'])->name('partner.show');
    Route::post('partner/terms', [\App\Http\Controllers\ArbitragePartnerController::class, 'acceptTerms'])->name('partner.terms');
    Route::post('partner/deposits', [\App\Http\Controllers\ArbitragePartnerController::class, 'storeDeposit'])->name('partner.deposits.store');
    Route::post('partner/reinvest', [\App\Http\Controllers\ArbitragePartnerController::class, 'reinvest'])->name('partner.reinvest');

    Route::post('partner/auto-reinvest', [\App\Http\Controllers\ArbitrageAutoReinvestController::class, 'update'])
        ->name('partner.auto-reinvest');

    Route::get('deposits', [\App\Http\Controllers\ArbitrageDepositController::class, 'index'])->name('deposits.index');
    Route::post('deposits/{deposit}/confirm', [\App\Http\Controllers\ArbitrageDepositController::class, 'confirm'])->name('deposits.confirm');
    Route::post('deposits/{deposit}/reject', [\App\Http\Controllers\ArbitrageDepositController::class, 'reject'])->name('deposits.reject');
    Route::get('deposits/{deposit}/proof', [\App\Http\Controllers\ArbitrageDepositController::class, 'proof'])->name('deposits.proof');
});


Route::middleware(['auth', 'active'])->prefix('arbitrage')->name('arbitrage.')->group(function () {
    Route::get('pools', [\App\Http\Controllers\ArbitragePoolController::class, 'index'])->name('pools.index');
    Route::post('pools/finalize', [\App\Http\Controllers\ArbitragePoolController::class, 'finalize'])->name('pools.finalize');

    Route::get('partners', [\App\Http\Controllers\ArbitragePartnerAdminController::class, 'index'])->name('partners.index');
    Route::post('partners/{partner}/deposits', [\App\Http\Controllers\ArbitragePartnerAdminController::class, 'storeDeposit'])->name('partners.deposits.store');
});

Route::middleware(['auth', 'active'])->post('/arbitrage/partner/paystack', [\App\Http\Controllers\ArbitragePaystackController::class, 'start'])
    ->name('arbitrage.partner.paystack');

Route::get('/arbitrage/paystack/callback', [\App\Http\Controllers\ArbitragePaystackController::class, 'callback'])
    ->middleware('throttle:30,1')
    ->name('arbitrage.paystack.callback');

Route::post('/webhooks/paystack', [\App\Http\Controllers\ArbitragePaystackController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('paystack.webhook');

Route::view('/arbitrage/terms', 'arbitrage.terms')->name('arbitrage.terms');


Route::middleware(['auth', 'active'])->prefix('arbitrage')->name('arbitrage.')->group(function () {
    Route::get('principal', [\App\Http\Controllers\ArbitragePrincipalWithdrawalController::class, 'index'])->name('principal.index');
    Route::post('principal/{withdrawal}/release', [\App\Http\Controllers\ArbitragePrincipalWithdrawalController::class, 'release'])->name('principal.release');
    Route::post('partner/principal', [\App\Http\Controllers\ArbitragePrincipalWithdrawalController::class, 'store'])->name('partner.principal.request');
    Route::post('partner/principal/{withdrawal}/cancel', [\App\Http\Controllers\ArbitragePrincipalWithdrawalController::class, 'cancel'])->name('partner.principal.cancel');
});

Route::middleware(['auth', 'active'])->prefix('arbitrage')->name('arbitrage.')->group(function () {
    Route::get('partner/kyc', [\App\Http\Controllers\ArbitrageKycController::class, 'create'])->name('partner.kyc.create');
    Route::post('partner/kyc', [\App\Http\Controllers\ArbitrageKycController::class, 'store'])
        ->middleware('throttle:6,1')->name('partner.kyc.store');
    Route::post('partner/kyc/draft', [\App\Http\Controllers\ArbitrageKycController::class, 'saveDraft'])
        ->middleware('throttle:60,1')->name('partner.kyc.draft');
    Route::delete('partner/kyc/draft', [\App\Http\Controllers\ArbitrageKycController::class, 'clearDraft'])
        ->name('partner.kyc.draft.clear');
});

Route::middleware(['auth', 'active'])->prefix('arbitrage/prospects')->name('arbitrage.prospects.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ArbitrageProspectController::class, 'index'])->name('index');
    Route::post('{prospect}/convert', [\App\Http\Controllers\ArbitrageProspectController::class, 'convert'])->name('convert');
    Route::post('{prospect}/reject', [\App\Http\Controllers\ArbitrageProspectController::class, 'reject'])->name('reject');
});

Route::middleware(['auth', 'active'])->prefix('arbitrage/kyc')->name('arbitrage.kyc.')->group(function () {
    $c = \App\Http\Controllers\ArbitrageKycReviewController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::get('{submission}', [$c, 'show'])->name('show');
    Route::post('{submission}/approve', [$c, 'approve'])->name('approve');
    Route::post('{submission}/reject', [$c, 'reject'])->name('reject');
    Route::middleware('throttle:30,1')->group(function () use ($c) {
        Route::post('{submission}/reveal/{what}', [$c, 'reveal'])->where('what', 'identity_numbers')->name('reveal');
        Route::get('{submission}/file/{which}', [$c, 'file'])->where('which', 'id_document|selfie')->name('file');
    });
});

Route::middleware(['auth', 'active'])->get('/notifications/feed', [\App\Http\Controllers\NotificationFeedController::class, 'index'])->name('notifications.feed');

Route::middleware(['auth', 'active'])->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProfileController::class, 'show'])->name('show');
    Route::get('/photo', [\App\Http\Controllers\ProfileController::class, 'photo'])->middleware('throttle:120,1')->name('photo');
    Route::post('/photo', [\App\Http\Controllers\ProfileController::class, 'update'])->middleware('throttle:10,1')->name('photo.update');
    Route::delete('/photo', [\App\Http\Controllers\ProfileController::class, 'destroy'])->middleware('throttle:10,1')->name('photo.destroy');
});
