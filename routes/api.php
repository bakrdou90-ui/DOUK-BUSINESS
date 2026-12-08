<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

/*
| API v1 — utilisée par les futures applications mobiles.
| Authentification par jeton Bearer (Laravel Sanctum).
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:auth')->name('auth.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });
});

/*
| Données de l'entreprise : en-tête « X-Company-Id » obligatoire.
*/
Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');

    Route::middleware('company')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
    });
});
