<?php

use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\RestaurantController;
use App\Http\Controllers\Web\Rider\DashboardController as RiderDashboardController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/search', SearchController::class)->name('search');
Route::get('/restaurants', [RestaurantController::class, 'index'])->name('restaurants.index');
Route::get('/restaurants/{restaurant}', [RestaurantController::class, 'show'])->name('restaurants.show');

Route::middleware('auth')->group(function () {
    Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{menuItem}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{menuItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/pay', [PaymentController::class, 'show'])->name('orders.pay');
    Route::get('/orders/{order}/pay/return', [PaymentController::class, 'returnFromStripe'])->name('orders.pay.return');
    Route::post('/orders/{order}/pay/razorpay', [PaymentController::class, 'confirmRazorpay'])->name('orders.pay.razorpay');
    Route::post('/orders/{order}/pay/razorpay/mock', [PaymentController::class, 'completeRazorpayMock'])->name('orders.pay.razorpay.mock');
    Route::post('/orders/{order}/pay/stripe', [PaymentController::class, 'confirmStripe'])->name('orders.pay.stripe');

    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('/owner', [OwnerDashboardController::class, 'index'])->name('owner.dashboard');
    Route::patch('/owner/orders/{order}/status', [OwnerDashboardController::class, 'updateOrderStatus'])
        ->name('owner.orders.status');
    Route::post('/owner/deliveries/{delivery}/assign', [OwnerDashboardController::class, 'assignRider'])
        ->name('owner.deliveries.assign');

    Route::get('/rider', [RiderDashboardController::class, 'index'])->name('rider.dashboard');
    Route::patch('/rider/deliveries/{delivery}/status', [RiderDashboardController::class, 'updateStatus'])
        ->name('rider.deliveries.status');

    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/admin/deliveries/{delivery}/assign', [AdminDashboardController::class, 'assignRider'])
        ->name('admin.deliveries.assign');
});
