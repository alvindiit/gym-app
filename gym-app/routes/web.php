<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\VerifyEmailController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('plans'));

Route::get('/plans', [PlanController::class, 'index'])->name('plans');
Route::post('/plans/{id}/select', [PlanController::class, 'select'])->whereNumber('id')->name('plans.select');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout/register', [CheckoutController::class, 'register'])->middleware('throttle:10,1')->name('checkout.register');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/checkout/order', [CheckoutController::class, 'placeOrder'])->name('checkout.order');

    Route::get('/orders/{orderNo}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{orderNo}/receipt', [OrderController::class, 'uploadReceipt'])->name('orders.receipt');

    Route::get('/account', [AccountController::class, 'index'])->name('account');

    Route::get('/verify-email', [VerifyEmailController::class, 'show'])->name('verify.show');
    Route::post('/verify-email', [VerifyEmailController::class, 'submit'])->middleware('throttle:10,1')->name('verify.submit');
    Route::post('/verify-email/resend', [VerifyEmailController::class, 'resend'])->middleware('throttle:5,1')->name('verify.resend');
});

Route::prefix('admin')->middleware(['auth', EnsureAdmin::class])->name('admin.')->group(function () {
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::get('/payments/{id}/receipt', [AdminOrderController::class, 'receipt'])->whereNumber('id')->name('payments.receipt');
    Route::post('/orders/{id}/confirm', [AdminOrderController::class, 'confirm'])->whereNumber('id')->name('orders.confirm');
    Route::post('/orders/{id}/reject', [AdminOrderController::class, 'reject'])->whereNumber('id')->name('orders.reject');
    Route::post('/users/{id}/verify', [AdminOrderController::class, 'verifyUser'])->whereNumber('id')->name('users.verify');
});
