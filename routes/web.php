<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminClassController;
use App\Http\Controllers\Admin\AdminMembershipController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPlanController;
use App\Http\Controllers\Admin\AdminScanController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillplzController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\VerifyEmailController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/lang/{locale}', function (Request $r, string $locale) {
    $r->session()->put('locale', $locale);

    return back();
})->whereIn('locale', array_keys(SetLocale::LOCALES))->name('lang.switch');

Route::get('/plans', [PlanController::class, 'index'])->name('plans');
Route::post('/plans/{id}/select', [PlanController::class, 'select'])->whereNumber('id')->name('plans.select');

// Classes: anyone can see the calendar; booking needs an account with a plan
Route::get('/classes', [ClassController::class, 'index'])->name('classes');
Route::get('/classes/login', [ClassController::class, 'login'])->name('classes.login');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout/register', [CheckoutController::class, 'register'])->middleware('throttle:10,1')->name('checkout.register');

// Billplz: the customer's browser coming back, and Billplz's server confirming (no login, no CSRF; both signed)
//
// return   = CUSTOMER. Their browser comes back after paying and sees the result.
//            Only happens if all goes smoothly (no closed tab, no dead battery, no lost internet).
//
// callback = BILLPLZ. Billplz's server tells our server directly, in the background.
//            Billplz ALWAYS sends it, because it cannot see our database and does not know if the return already
//            updated it. It sends again only if we do not answer 200 OK. The reliable one.
//
// Both call settle(): the first to arrive updates the DB. The second sees payments.status = 'confirmed' and does nothing.
// So WE prevent the double update, not Billplz.
Route::get('/payments/billplz/return', [BillplzController::class, 'returned'])->name('payments.billplz.return');
Route::post('/payments/billplz/callback', [BillplzController::class, 'callback'])->name('payments.billplz.callback');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->where('token', '[A-Za-z0-9]{64}')->name('password.reset');
Route::post('/reset-password/{token}', [PasswordResetController::class, 'reset'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:10,1')->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/checkout/order', [CheckoutController::class, 'placeOrder'])->name('checkout.order');

    Route::get('/orders/{orderNo}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{orderNo}/receipt', [OrderController::class, 'uploadReceipt'])->name('orders.receipt');
    Route::get('/orders/{orderNo}/receipt/{paymentId}', [OrderController::class, 'viewReceipt'])->whereNumber('paymentId')->name('orders.receipt.view');
    Route::post('/orders/{orderNo}/pay', [BillplzController::class, 'start'])->middleware('throttle:10,1')->name('orders.pay');
    Route::post('/orders/{orderNo}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::post('/classes/{slotId}/book', [ClassController::class, 'book'])->whereNumber('slotId')->middleware('throttle:20,1')->name('classes.book');
    Route::post('/bookings/{bookingId}/cancel', [ClassController::class, 'cancel'])->whereNumber('bookingId')->middleware('throttle:20,1')->name('bookings.cancel');

    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/account/history', [AccountController::class, 'history'])->name('account.history');
    Route::get('/account/payments', [AccountController::class, 'payments'])->name('account.payments');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:5,1')->name('profile.password');

    Route::get('/verify-email', [VerifyEmailController::class, 'show'])->name('verify.show');
    Route::post('/verify-email', [VerifyEmailController::class, 'submit'])->middleware('throttle:10,1')->name('verify.submit');
    Route::post('/verify-email/resend', [VerifyEmailController::class, 'resend'])->middleware('throttle:5,1')->name('verify.resend');
});

Route::prefix('admin')->middleware(['auth', EnsureAdmin::class])->name('admin.')->group(function () {
    Route::get('/scan', [AdminScanController::class, 'index'])->name('scan.index');
    Route::post('/scan', [AdminScanController::class, 'find'])->name('scan.find');
    Route::get('/scan/history', [AdminScanController::class, 'history'])->name('scan.history');
    Route::get('/scan/{token}', [AdminScanController::class, 'show'])->where('token', '[A-Za-z0-9]{6}')->name('scan.show');
    Route::post('/scan/{token}/use', [AdminScanController::class, 'useSession'])->where('token', '[A-Z0-9]{6}')->name('scan.use');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::get('/payments/{id}/receipt', [AdminOrderController::class, 'receipt'])->whereNumber('id')->name('payments.receipt');
    Route::post('/orders/{id}/confirm', [AdminOrderController::class, 'confirm'])->whereNumber('id')->name('orders.confirm');
    Route::post('/orders/{id}/reject', [AdminOrderController::class, 'reject'])->whereNumber('id')->name('orders.reject');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{id}', [AdminUserController::class, 'show'])->whereNumber('id')->name('users.show');
    Route::post('/users/{id}/block', [AdminUserController::class, 'block'])->whereNumber('id')->name('users.block');
    Route::post('/users/{id}/make-admin', [AdminUserController::class, 'makeAdmin'])->whereNumber('id')->middleware('throttle:10,1')->name('users.makeAdmin');
    Route::post('/users/{id}/remove-admin', [AdminUserController::class, 'removeAdmin'])->whereNumber('id')->middleware('throttle:10,1')->name('users.removeAdmin');
    Route::post('/users/{id}/unblock', [AdminUserController::class, 'unblock'])->whereNumber('id')->name('users.unblock');
    Route::post('/users/{id}/verify', [AdminOrderController::class, 'verifyUser'])->whereNumber('id')->name('users.verify');
    Route::get('/plans', [AdminPlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/new', [AdminPlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [AdminPlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{id}/edit', [AdminPlanController::class, 'edit'])->whereNumber('id')->name('plans.edit');
    Route::post('/plans/{id}', [AdminPlanController::class, 'update'])->whereNumber('id')->name('plans.update');
    Route::get('/classes', [AdminClassController::class, 'index'])->name('classes.index');
    Route::get('/classes/new', [AdminClassController::class, 'create'])->name('classes.create');
    Route::post('/classes', [AdminClassController::class, 'store'])->name('classes.store');
    Route::get('/classes/slots/{id}', [AdminClassController::class, 'slot'])->whereNumber('id')->name('classes.slot');
    Route::post('/classes/slots/{id}', [AdminClassController::class, 'updateSlot'])->whereNumber('id')->name('classes.slot.update');
    Route::post('/classes/slots/{id}/cancel', [AdminClassController::class, 'cancelSlot'])->whereNumber('id')->name('classes.slot.cancel');
    Route::get('/classes/{id}/edit', [AdminClassController::class, 'editClass'])->whereNumber('id')->name('classes.class.edit');
    Route::post('/classes/{id}', [AdminClassController::class, 'updateClass'])->whereNumber('id')->name('classes.class.update');
    Route::post('/memberships/{id}/adjust', [AdminMembershipController::class, 'adjust'])->whereNumber('id')->middleware('throttle:30,1')->name('memberships.adjust');
});
