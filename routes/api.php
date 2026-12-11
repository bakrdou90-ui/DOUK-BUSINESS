<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SaleController;
use App\Http\Controllers\Api\V1\StockController;
use Illuminate\Support\Facades\Route;

/*
| API v1 — applications mobiles.
| 1. POST /auth/login → jeton Bearer
| 2. GET  /companies  → choix de l'entreprise
| 3. Requêtes métier avec l'en-tête « X-Company-Id »
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:auth')->name('auth.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');

        Route::middleware('company')->group(function () {
            Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
            Route::get('/dashboard', DashboardController::class)->name('dashboard');

            Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
            Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
            Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
            Route::post('/sales/{sale}/confirm', [SaleController::class, 'confirm'])->name('sales.confirm');
            Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
            Route::post('/sales/{sale}/invoice', [InvoiceController::class, 'fromOrder'])->name('sales.invoice');

            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->name('invoices.issue');

            Route::get('/treasury-accounts', [PaymentController::class, 'accounts'])->name('treasury-accounts.index');
            Route::get('/transaction-categories', [PaymentController::class, 'categories'])->name('transaction-categories.index');
            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');

            Route::get('/warehouses', [StockController::class, 'warehouses'])->name('warehouses.index');
            Route::get('/stock-movements', [StockController::class, 'index'])->name('stock-movements.index');
            Route::post('/stock-movements', [StockController::class, 'store'])->name('stock-movements.store');
        });
    });
});
