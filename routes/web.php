<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\TenantDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/tickets', [TenantDashboardController::class, 'storeTicket'])->name('tenant.tickets.store');
});

if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}