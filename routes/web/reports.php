<?php

use App\Http\Controllers\Reports\ReportController;
use Illuminate\Support\Facades\Route;

Route::controller(ReportController::class)->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/sales', 'sales')->name('sales');
    Route::get('/margins', 'margins')->name('margins');
    Route::get('/purchases', 'purchases')->name('purchases');
    Route::get('/aging', 'aging')->name('aging');
    Route::get('/stock', 'stock')->name('stock');
    Route::get('/cash-flow', 'cashFlow')->name('cash-flow');
    Route::get('/income-statement', 'incomeStatement')->name('income-statement');
});
