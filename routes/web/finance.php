<?php

use App\Http\Controllers\Finance\BalanceController;
use App\Http\Controllers\Finance\ExchangeRateController;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Controllers\Finance\TransactionCategoryController;
use App\Http\Controllers\Finance\TreasuryAccountController;
use Illuminate\Support\Facades\Route;

Route::prefix('finance')->name('finance.')->group(function () {
    // Comptes de trésorerie (caisses, banques, mobile money)
    Route::resource('accounts', TreasuryAccountController::class)->except('destroy');
    Route::get('/accounts/{account}/export', [TreasuryAccountController::class, 'export'])->name('accounts.export');

    // Opérations
    Route::controller(PaymentController::class)->prefix('payments')->name('payments.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/export', 'export')->name('export');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/transfer', 'transferForm')->name('transfer');
        Route::post('/transfer', 'transfer')->name('transfer.store');
        Route::get('/{payment}', 'show')->name('show');
        Route::get('/{payment}/print', 'print')->name('print');
        Route::post('/{payment}/cancel', 'cancel')->name('cancel');
    });

    Route::get('/rates', [ExchangeRateController::class, 'index'])->name('rates.index');
    Route::post('/rates', [ExchangeRateController::class, 'store'])->name('rates.store');
    Route::delete('/rates/{rate}', [ExchangeRateController::class, 'destroy'])->name('rates.destroy');

    Route::get('/categories', [TransactionCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [TransactionCategoryController::class, 'store'])->name('categories.store');
    Route::post('/categories/{category}/toggle', [TransactionCategoryController::class, 'toggle'])->name('categories.toggle');

    // Soldes clients / fournisseurs
    Route::get('/balances', [BalanceController::class, 'index'])->name('balances.index');
    Route::get('/balances/export', [BalanceController::class, 'export'])->name('balances.export');
});
