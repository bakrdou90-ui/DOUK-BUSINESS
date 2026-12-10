<?php

use App\Http\Controllers\Purchases\SupplierController;
use App\Http\Controllers\Sales\CustomerController;
use App\Http\Controllers\Sales\DeliveryController;
use App\Http\Controllers\Sales\OrderController;
use App\Http\Controllers\Sales\QuoteController;
use Illuminate\Support\Facades\Route;

// Clients et fournisseurs (export avant la ressource pour ne pas être pris pour /customers/{customer})
Route::get('/customers/export', [CustomerController::class, 'export'])->name('customers.export');
Route::resource('customers', CustomerController::class);
Route::get('/suppliers/export', [SupplierController::class, 'export'])->name('suppliers.export');
Route::resource('suppliers', SupplierController::class);

Route::prefix('sales')->name('sales.')->group(function () {
    // Devis
    Route::get('/quotes/export', [QuoteController::class, 'export'])->name('quotes.export');
    Route::resource('quotes', QuoteController::class)->parameters(['quotes' => 'sale'])->except('destroy');
    Route::controller(QuoteController::class)->prefix('quotes/{sale}')->name('quotes.')->group(function () {
        Route::get('/print', 'print')->name('print');
        Route::post('/send', 'send')->name('send');
        Route::post('/accept', 'accept')->name('accept');
        Route::post('/refuse', 'refuse')->name('refuse');
        Route::post('/convert', 'convert')->name('convert');
        Route::post('/cancel', 'cancel')->name('cancel');
        Route::post('/duplicate', 'duplicate')->name('duplicate');
    });

    // Commandes clients
    Route::get('/orders/export', [OrderController::class, 'export'])->name('orders.export');
    Route::resource('orders', OrderController::class)->parameters(['orders' => 'sale'])->except('destroy');
    Route::controller(OrderController::class)->prefix('orders/{sale}')->name('orders.')->group(function () {
        Route::get('/print', 'print')->name('print');
        Route::post('/confirm', 'confirm')->name('confirm');
        Route::post('/cancel', 'cancel')->name('cancel');
        Route::post('/duplicate', 'duplicate')->name('duplicate');
        Route::get('/deliver', 'deliverForm')->name('deliver');
        Route::post('/deliver', 'deliver')->name('deliver.store');
    });

    // Bons de livraison
    Route::controller(DeliveryController::class)->prefix('deliveries')->name('deliveries.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{delivery}', 'show')->name('show');
        Route::get('/{delivery}/print', 'print')->name('print');
        Route::post('/{delivery}/cancel', 'cancel')->name('cancel');
    });
});
