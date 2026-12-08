<?php

use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\ProductController;
use App\Http\Controllers\Inventory\ProductTransferController;
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\Inventory\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::resource('categories', CategoryController::class)->except(['create', 'show']);
// Import / export (avant la ressource pour ne pas être pris pour /products/{product})
Route::controller(ProductTransferController::class)->prefix('products')->name('products.')->group(function () {
    Route::get('/export', 'export')->name('export');
    Route::get('/import', 'create')->name('import');
    Route::get('/import/template', 'template')->name('import.template');
    Route::post('/import', 'store')->name('import.store');
});
Route::resource('products', ProductController::class);
Route::resource('warehouses', WarehouseController::class)->except(['show', 'destroy']);

Route::prefix('stock')->name('stock.')->controller(StockMovementController::class)->group(function () {
    Route::get('/movements', 'index')->name('movements.index');
    Route::get('/movements/export', 'export')->name('movements.export');
    Route::get('/movements/create', 'create')->name('movements.create');
    Route::post('/movements', 'store')->name('movements.store');
    Route::get('/transfer', 'transferForm')->name('transfer.create');
    Route::post('/transfer', 'transfer')->name('transfer.store');
});
