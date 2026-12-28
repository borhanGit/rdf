<?php

use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MoneyController;
use App\Http\Controllers\Admin\MonthlyClosingController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\QuickSaleController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SmsLogController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SupplierController;
use Illuminate\Support\Facades\Route;

/*
 * The `admin` middleware admits super-admins (is_admin) and any user that holds
 * at least one role (staff). Per-action permission checks live in each controller
 * constructor via Spatie's `permission:` middleware (mirroring the proofsell
 * reference). Super-admins bypass those checks via the Gate::before in
 * AuthServiceProvider.
 */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [DashboardController::class, 'search'])->name('search.api');

    // Admin's own profile + password (available to any staff member)
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Quick Sell (POS)
    Route::prefix('quick-sell')->name('quick-sell.')->group(function () {
        Route::get('/', [QuickSaleController::class, 'index'])->name('index');
        Route::post('/add/{product}', [QuickSaleController::class, 'addItem'])->name('add-item');
        Route::post('/remove/{key}', [QuickSaleController::class, 'removeItem'])->name('remove-item');
        Route::post('/update-qty/{key}', [QuickSaleController::class, 'updateQuantity'])->name('update-quantity');
        Route::post('/clear', [QuickSaleController::class, 'clearCart'])->name('clear-cart');
        Route::get('/customer/search', [QuickSaleController::class, 'searchCustomer'])->name('customer.search');
        Route::post('/customer/quick-add', [QuickSaleController::class, 'quickAddCustomer'])->name('customer.quick-add');
        Route::post('/store', [QuickSaleController::class, 'store'])->name('store');
        Route::get('/star-customer/{user}', [QuickSaleController::class, 'starCustomer'])->name('star-customer');
    });

    Route::resource('products', AdminProductController::class)->except('show')->names('products');
    Route::post('/products/{product}/toggle-active', [AdminProductController::class, 'toggleActive'])->name('products.toggle-active');
    Route::post('/products/{product}/toggle-online', [AdminProductController::class, 'toggleOnline'])->name('products.toggle-online');
    Route::post('/products/{product}/toggle-todays-deal', [AdminProductController::class, 'toggleTodaysDeal'])->name('products.toggle-todays-deal');
    Route::post('/products/bulk-delete', [AdminProductController::class, 'bulkDelete'])->name('products.bulk-delete');
    Route::get('/products/{product}/label', [AdminProductController::class, 'label'])->name('products.label');
    Route::delete('/products/{product}/media/{media}', [AdminProductController::class, 'deleteMedia'])->name('products.media.delete');

    Route::resource('categories', CategoryController::class)->except('show')->names('categories');

    // Centralized Media Gallery
    Route::prefix('media')->name('media.')->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::get('/browse', [MediaController::class, 'browse'])->name('browse');
        Route::post('/upload', [MediaController::class, 'upload'])->name('upload');
        Route::delete('/{media}', [MediaController::class, 'destroy'])->name('destroy');
    });

    Route::get('/attributes', [AttributeController::class, 'index'])->name('attributes.index');
    Route::post('/attributes', [AttributeController::class, 'store'])->name('attributes.store');
    Route::get('/attributes/{attribute}/edit', [AttributeController::class, 'edit'])->name('attributes.edit');
    Route::put('/attributes/{attribute}', [AttributeController::class, 'update'])->name('attributes.update');
    Route::delete('/attributes/{attribute}', [AttributeController::class, 'destroy'])->name('attributes.destroy');
    Route::post('/attributes/{attribute}/values', [AttributeController::class, 'storeValue'])->name('attributes.values.store');
    Route::put('/attributes/{attribute}/values/{value}', [AttributeController::class, 'updateValue'])->name('attributes.values.update');
    Route::delete('/attributes/{attribute}/values/{value}', [AttributeController::class, 'destroyValue'])->name('attributes.values.destroy');

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [AdminOrderController::class, 'index'])->name('index');
        Route::post('/bulk-delete', [AdminOrderController::class, 'bulkDelete'])->name('bulk-delete');
        Route::get('/{order}/invoice', [AdminOrderController::class, 'downloadInvoice'])->name('invoice');
        Route::get('/{order}', [AdminOrderController::class, 'show'])->name('show');
        Route::post('/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('update-status');
        Route::post('/{order}/payment', [AdminOrderController::class, 'updatePayment'])->name('update-payment');
        Route::post('/{order}/tracking', [AdminOrderController::class, 'updateTrackingCode'])->name('update-tracking');
        Route::post('/{order}/due/collect', [AdminOrderController::class, 'collectDuePayment'])->name('collect-due');
        Route::get('/{order}/receipt', [AdminOrderController::class, 'receipt'])->name('receipt');
        Route::delete('/{order}', [AdminOrderController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/products', [ReportController::class, 'products'])->name('products');
        Route::get('/customers', [ReportController::class, 'customers'])->name('customers');
        Route::get('/seasonal', [ReportController::class, 'seasonal'])->name('seasonal');
        Route::get('/due', [ReportController::class, 'due'])->name('due');
        Route::get('/due/pdf', [ReportController::class, 'duePdf'])->name('due.pdf');
        Route::get('/due-orders/{customer}', [ReportController::class, 'dueOrders'])->name('due-orders');
        Route::get('/due-orders/{customer}/pdf', [ReportController::class, 'dueOrdersPdf'])->name('due-orders.pdf');
        Route::post('/due-orders/{customer}/orders/{order}/pay', [ReportController::class, 'payDue'])->name('due-orders.pay');
        Route::post('/due-orders/{customer}/collect', [ReportController::class, 'collectCash'])->name('due-orders.collect');
        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/profit-loss/pdf', [ReportController::class, 'profitLossPdf'])->name('profit-loss.pdf');
        Route::get('/expense', [ReportController::class, 'expense'])->name('expense');
        Route::get('/expense/pdf', [ReportController::class, 'expensePdf'])->name('expense.pdf');
        Route::get('/purchase-sale', [ReportController::class, 'purchaseSale'])->name('purchase-sale');
        Route::get('/purchase-sale/pdf', [ReportController::class, 'purchaseSalePdf'])->name('purchase-sale.pdf');
        Route::get('/collections', [ReportController::class, 'collections'])->name('collections');
        Route::post('/collections/courier-collect', [ReportController::class, 'courierCollect'])->name('collections.collect');
        Route::get('/collections/pdf', [ReportController::class, 'collectionsPdf'])->name('collections.pdf');
    });

    // SMS due reminders: log + "not sent" tracking
    Route::get('/sms-logs', [SmsLogController::class, 'index'])->name('sms-logs.index');

    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::post('/{product}/update', [InventoryController::class, 'update'])->name('update');
        Route::post('/{product}/adjust', [InventoryController::class, 'adjust'])->name('adjust');
        Route::get('/export', [InventoryController::class, 'export'])->name('export');
    });

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->name('create');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
    });

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings/branding', [SettingController::class, 'updateBranding'])->name('settings.branding.update');
    Route::post('/settings/payments', [SettingController::class, 'updatePayments'])->name('settings.payments.update');
    Route::post('/settings/stripe', [SettingController::class, 'updateStripe'])->name('settings.stripe.update');
    Route::post('/settings/sslcommerz', [SettingController::class, 'updateSslcommerz'])->name('settings.sslcommerz.update');
    Route::post('/settings/free-delivery', [SettingController::class, 'updateFreeDelivery'])->name('settings.free-delivery.update');
    Route::post('/settings/banners', [SettingController::class, 'storeBanner'])->name('settings.banners.store');
    Route::put('/settings/banners/{banner}', [SettingController::class, 'updateBanner'])->name('settings.banners.update');
    Route::delete('/settings/banners/{banner}', [SettingController::class, 'deleteBanner'])->name('settings.banners.destroy');
    Route::post('/settings/star-customer', [SettingController::class, 'updateStarCustomer'])->name('settings.star-customer.update');
    Route::post('/settings/sms', [SettingController::class, 'updateSms'])->name('settings.sms.update');
    Route::post('/settings/sms/test', [SettingController::class, 'testSms'])->middleware('throttle:3,1')->name('settings.sms.test');
    Route::post('/settings/sms/balance', [SettingController::class, 'refreshSmsBalance'])->name('settings.sms.balance');
    Route::post('/settings/todays-deal', [SettingController::class, 'updateTodaysDealBanner'])->name('settings.todays-deal.update');
    Route::delete('/settings/todays-deal', [SettingController::class, 'deleteTodaysDealBanner'])->name('settings.todays-deal.destroy');
    Route::post('/settings/social-media', [SettingController::class, 'updateSocialMedia'])->name('settings.social-media.update');
    Route::post('/settings/theme-colors', [SettingController::class, 'updateThemeColors'])->name('settings.theme-colors.update');
    Route::post('/settings/chat', [SettingController::class, 'updateChat'])->name('settings.chat.update');
    Route::post('/settings/facebook-reels', [SettingController::class, 'updateFacebookReels'])->name('settings.fb-reels.update');
    Route::post('/settings/facebook-reels/sync', [SettingController::class, 'syncFacebookReels'])->name('settings.fb-reels.sync');
    Route::post('/settings/help-faq', [SettingController::class, 'updateHelpFaqs'])->name('settings.help-faq.update');
    Route::post('/settings/clear-homepage-cache', [SettingController::class, 'clearHomepageCache'])->name('settings.clear-homepage-cache');

    // ═══ Phase 3 — Business Management (additive) ═══

    Route::prefix('money')->name('money.')->group(function () {
        Route::get('/', [MoneyController::class, 'index'])->name('index');
        Route::post('/owner-add', [MoneyController::class, 'ownerAdd'])->name('owner-add');
        Route::post('/owner-withdraw', [MoneyController::class, 'ownerWithdraw'])->name('owner-withdraw');
        Route::post('/expense', [MoneyController::class, 'storeExpense'])->name('expense');
    });

    Route::prefix('suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('index');
        Route::post('/', [SupplierController::class, 'store'])->name('store');
        Route::get('/pdf', [SupplierController::class, 'pdfList'])->name('pdf');
        Route::get('/create', [SupplierController::class, 'create'])->name('create');
        Route::get('/{supplier}', [SupplierController::class, 'show'])->name('show');
        Route::get('/{supplier}/pdf', [SupplierController::class, 'pdf'])->name('show.pdf');
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->name('edit');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
        Route::post('/{supplier}/pay', [SupplierController::class, 'pay'])->name('pay');
    });

    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->name('store');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->name('show');
        Route::post('/{purchase}/pay', [PurchaseController::class, 'pay'])->name('pay');
    });

    Route::prefix('closing')->name('closing.')->group(function () {
        Route::get('/', [MonthlyClosingController::class, 'index'])->name('index');
        Route::post('/close', [MonthlyClosingController::class, 'close'])->name('close');
    });

    Route::resource('roles', RoleController::class);
    Route::resource('staffs', StaffController::class);
});
