<?php

use App\Http\Controllers\Invoicing\CustomerInvoiceController;
use App\Http\Controllers\Invoicing\SupplierInvoiceController;
use App\Http\Controllers\Purchases\PurchaseOrderController;
use App\Http\Controllers\Purchases\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::prefix('purchases')->name('purchases.')->group(function () {
    // Commandes fournisseurs
    Route::get('/orders/export', [PurchaseOrderController::class, 'export'])->name('orders.export');
    Route::resource('orders', PurchaseOrderController::class)->parameters(['orders' => 'purchaseOrder'])->except('destroy');
    Route::controller(PurchaseOrderController::class)->prefix('orders/{purchaseOrder}')->name('orders.')->group(function () {
        Route::get('/print', 'print')->name('print');
        Route::post('/confirm', 'confirm')->name('confirm');
        Route::post('/cancel', 'cancel')->name('cancel');
        Route::post('/duplicate', 'duplicate')->name('duplicate');
        Route::get('/receive', 'receiveForm')->name('receive');
        Route::post('/receive', 'receive')->name('receive.store');
        Route::post('/invoice', 'invoice')->name('invoice');
    });

    // Bons de réception
    Route::controller(ReceiptController::class)->prefix('receipts')->name('receipts.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{receipt}', 'show')->name('show');
        Route::get('/{receipt}/print', 'print')->name('print');
        Route::post('/{receipt}/cancel', 'cancel')->name('cancel');
    });
});

// Factures : clients (et avoirs) sous /invoices, fournisseurs sous /purchases/invoices
foreach (['invoices' => ['', CustomerInvoiceController::class], 'supplier-invoices' => ['purchases', SupplierInvoiceController::class]] as $name => [$prefix, $controller]) {
    Route::prefix($prefix)->group(function () use ($name, $controller) {
        Route::get('/invoices/export', [$controller, 'export'])->name("{$name}.export");
        Route::resource('invoices', $controller)->names($name)->parameters(['invoices' => 'invoice']);
        Route::controller($controller)->prefix('invoices/{invoice}')->name("{$name}.")->group(function () {
            Route::get('/print', 'print')->name('print');
            Route::post('/issue', 'issue')->name('issue');
            Route::post('/cancel', 'cancel')->name('cancel');
        });
    });
}
Route::post('/sales/orders/{sale}/invoice', [CustomerInvoiceController::class, 'fromOrder'])->name('sales.orders.invoice');
