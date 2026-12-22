<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CronBillingController;
use App\Http\Controllers\GithubAuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OtpVerificationController;
use App\Http\Controllers\TenantDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/verify/invoice/{invoiceNumber}', [InvoiceController::class, 'verify'])->name('invoices.verify');
Route::post('/internal/cron/billing', CronBillingController::class)->name('cron.billing');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/github/redirect', [GithubAuthController::class, 'redirect'])->name('auth.github.redirect');
});
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::get('/auth/github/callback', [GithubAuthController::class, 'callback'])->name('auth.github.callback');

Route::middleware(['auth', 'throttle:10,1'])->group(function () {
    Route::post('/email/verify-otp', [OtpVerificationController::class, 'verify'])->name('otp.verify');
    Route::post('/email/otp/resend', [OtpVerificationController::class, 'resend'])->name('otp.resend');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/tickets', [TenantDashboardController::class, 'storeTicket'])->name('tenant.tickets.store');
    Route::post('/rooms/{room}/book', [BookingController::class, 'store'])->name('bookings.store');
    Route::post('/leases/{lease}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/pay', [InvoiceController::class, 'simulatePay'])->name('invoices.pay');
});

if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}