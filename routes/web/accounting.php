<?php

use App\Http\Controllers\Accounting\EntryController;
use App\Http\Controllers\Accounting\LedgerAccountController;
use App\Http\Controllers\Accounting\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('accounting')->name('accounting.')->group(function () {
    // Journaux et écritures
    Route::get('/entries', [EntryController::class, 'index'])->name('entries.index');
    Route::get('/entries/export', [EntryController::class, 'export'])->name('entries.export');
    Route::get('/entries/create', [EntryController::class, 'create'])->name('entries.create');
    Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
    Route::get('/entries/{entry}', [EntryController::class, 'show'])->name('entries.show');
    Route::post('/entries/{entry}/reverse', [EntryController::class, 'reverse'])->name('entries.reverse');

    // Plan comptable
    Route::get('/accounts', [LedgerAccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [LedgerAccountController::class, 'store'])->name('accounts.store');
    Route::post('/accounts/{account}/toggle', [LedgerAccountController::class, 'toggle'])->name('accounts.toggle');

    // États
    Route::get('/trial-balance', [ReportController::class, 'trialBalance'])->name('trial-balance');
    Route::get('/trial-balance/export', [ReportController::class, 'trialBalanceExport'])->name('trial-balance.export');
    Route::get('/ledger', [ReportController::class, 'ledger'])->name('ledger');
    Route::get('/ledger/export', [ReportController::class, 'ledgerExport'])->name('ledger.export');
});
