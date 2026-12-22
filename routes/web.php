<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CronBillingController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\TenantDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/verify/invoice/{invoiceNumber}', [InvoiceController::class, 'verify'])->name('invoices.verify');
Route::post('/internal/cron/billing', CronBillingController::class)->name('cron.billing');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/tickets', [TenantDashboardController::class, 'storeTicket'])->name('tenant.tickets.store');
    Route::post('/rooms/{room}/book', [BookingController::class, 'store'])->name('bookings.store');

    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/pay', [InvoiceController::class, 'simulatePay'])->name('invoices.pay');
});

if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}