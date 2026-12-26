<?php

use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CronBillingController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\GithubAuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OtpVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantDashboardController;
use Illuminate\Support\Facades\Route;

// Halaman Publik & Jelajah Customer
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/lokasi', [ExploreController::class, 'locations'])->name('locations');
Route::get('/fasilitas', [ExploreController::class, 'facilities'])->name('facilities');
Route::view('/panduan', 'pages.panduan')->name('guide');
Route::view('/bantuan', 'pages.bantuan')->name('help');
Route::view('/privasi', 'pages.kebijakan-privasi')->name('privacy');
Route::view('/syarat-ketentuan', 'pages.syarat-ketentuan')->name('terms');
Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/profil/avatar/{user}', [ProfileController::class, 'avatar'])->name('profile.avatar');

Route::get('/verify/invoice/{invoiceNumber}', [InvoiceController::class, 'verify'])->name('invoices.verify');
Route::post('/internal/cron/billing', CronBillingController::class)->name('cron.billing');

// Social OAuth (Google & GitHub)
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::get('/auth/github/redirect', [GithubAuthController::class, 'redirect'])->name('auth.github.redirect');
Route::get('/auth/github/callback', [GithubAuthController::class, 'callback'])->name('auth.github.callback');

// Verifikasi OTP Email (hanya perlu login, belum verified)
Route::middleware(['auth'])->group(function () {
    Route::post('/email/otp/verify', [OtpVerificationController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('otp.verify');
    Route::post('/email/otp/resend', [OtpVerificationController::class, 'resend'])
        ->middleware('throttle:5,1')
        ->name('otp.resend');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');
    Route::get('/favorit', [ExploreController::class, 'favorites'])->name('favorites');
    Route::get('/transaksi', [TenantDashboardController::class, 'invoices'])->name('tenant.invoices');
    Route::redirect('/tagihan', '/transaksi', 301);
    Route::get('/laporan', [TenantDashboardController::class, 'tickets'])->name('tenant.tickets');
    Route::post('/dashboard/tickets', [TenantDashboardController::class, 'storeTicket'])->name('tenant.tickets.store');

    // Profil Customer (pakai customer.profile.edit agar tidak bentrok dengan routes/settings.php)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('customer.profile.edit');
    Route::put('/profil', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profil/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');

    Route::post('/rooms/{room}/book', [BookingController::class, 'store'])->name('bookings.store');
    Route::post('/leases/{lease}/cancel', [BookingController::class, 'cancel'])->name('leases.cancel');

    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/pay', [InvoiceController::class, 'simulatePay'])->name('invoices.pay');
    Route::post('/invoices/{invoice}/upload-proof', [InvoiceController::class, 'uploadProof'])->name('invoices.upload-proof');
    Route::get('/payments/{payment}/proof', [InvoiceController::class, 'viewProof'])->name('payments.proof');

    // Export Laporan Pemasukan (Admin / Owner / Staff)
    Route::get('/admin/reports/income/csv', [AdminReportController::class, 'exportCsv'])->name('admin.reports.income.csv');
    Route::get('/admin/reports/income/pdf', [AdminReportController::class, 'exportPdf'])->name('admin.reports.income.pdf');
});

if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}