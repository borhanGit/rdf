<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController as CustomerDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SslCommerzController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [HomeController::class, 'shop'])->name('shop.index');
Route::get('/category/{slug}', [HomeController::class, 'category'])->name('category.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/product/variant-price', [ProductController::class, 'variantPrice'])->name('product.variant-price');

// Storefront ordering (cart + checkout) is customer-only — admins sell
// through Quick Sell / manual orders in the admin panel.
Route::middleware('not.admin')->prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::post('/update/{key}', [CartController::class, 'update'])->name('update');
    Route::delete('/remove/{key}', [CartController::class, 'remove'])->name('remove');
});

Route::middleware('not.admin')->prefix('checkout')->name('checkout.')->group(function () {
    Route::get('/', [CheckoutController::class, 'index'])->name('index');
    Route::post('/place-order', [CheckoutController::class, 'placeOrder'])->name('place-order');
    Route::get('/payment/{order}', [PaymentController::class, 'pay'])->name('payment');
});

Route::prefix('payment')->name('payment.')->group(function () {
    Route::post('/stripe/{order}', [PaymentController::class, 'stripeSession'])->name('stripe.session');
    Route::get('/stripe/success/{order}', [PaymentController::class, 'stripeSuccess'])->name('stripe.success');
    Route::get('/stripe/cancel/{order}', [PaymentController::class, 'stripeCancel'])->name('stripe.cancel');

    // IPN registered BEFORE the {order} routes so "ipn" is not bound as an
    // order id. CSRF-exempt (external gateway callback) + throttled.
    Route::post('/sslcommerz/ipn', [SslCommerzController::class, 'ipn'])->middleware('throttle:30,1')->name('sslcommerz.ipn');
    Route::post('/sslcommerz/{order}', [SslCommerzController::class, 'session'])->name('sslcommerz.session');
    // SSLCommerz returns via browser POST (auto-submit form); accept GET too.
    // All three are CSRF-exempt and re-verify val_id server-side.
    Route::match(['get', 'post'], '/sslcommerz/success/{order}', [SslCommerzController::class, 'success'])->name('sslcommerz.success');
    Route::match(['get', 'post'], '/sslcommerz/fail/{order}', [SslCommerzController::class, 'fail'])->name('sslcommerz.fail');
    Route::match(['get', 'post'], '/sslcommerz/cancel/{order}', [SslCommerzController::class, 'cancel'])->name('sslcommerz.cancel');
});

Route::get('/order/{order}/thankyou', [OrderController::class, 'thankyou'])->name('orders.thankyou');

Route::get('/help-support', [PageController::class, 'helpSupport'])->name('pages.help-support');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    // Throttled to blunt brute-force attempts (5 tries / minute per IP).
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:5,1')->name('register.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// In-app notifications (used by both the admin panel and the customer account).
Route::middleware('auth')->group(function () {
    Route::get('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

Route::middleware(['auth', 'not.admin'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', [CustomerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [CustomerDashboardController::class, 'orders'])->name('orders');
    Route::get('/orders/{order}', [CustomerDashboardController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [CustomerDashboardController::class, 'cancel'])->name('orders.cancel');
    Route::get('/profile', [CustomerDashboardController::class, 'profile'])->name('profile');
    Route::put('/profile', [CustomerDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [CustomerDashboardController::class, 'updatePassword'])->name('password.update');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});
