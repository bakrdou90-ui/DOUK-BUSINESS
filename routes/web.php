<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Company\CompanyController;
use App\Http\Controllers\Company\MemberController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\ProductController;
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\Inventory\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

/*
| Invités : connexion et mot de passe oublié
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:auth')->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:auth')->name('password.update');
});

/*
| Utilisateurs connectés
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Entreprises (accessibles même sans entreprise active)
    Route::resource('companies', CompanyController::class)->except(['show', 'destroy']);
    Route::post('/companies/{company}/switch', [CompanyController::class, 'switch'])->name('companies.switch');

    // Administration de la plateforme (super administrateur)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
    });

    /*
    | Modules rattachés à l'entreprise active
    */
    Route::middleware('company')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::resource('members', MemberController::class)->except('show')->parameters(['members' => 'member']);

        // Phase 3 : produits et stocks
        Route::resource('categories', CategoryController::class)->except(['create', 'show']);
        Route::resource('products', ProductController::class);
        Route::resource('warehouses', WarehouseController::class)->except(['show', 'destroy']);
        Route::get('/stock/movements', [StockMovementController::class, 'index'])->name('stock.movements.index');
        Route::get('/stock/movements/create', [StockMovementController::class, 'create'])->name('stock.movements.create');
        Route::post('/stock/movements', [StockMovementController::class, 'store'])->name('stock.movements.store');
        Route::get('/stock/transfer', [StockMovementController::class, 'transferForm'])->name('stock.transfer.create');
        Route::post('/stock/transfer', [StockMovementController::class, 'transfer'])->name('stock.transfer.store');

        // Phases suivantes : ventes, achats, finances, comptabilité, RH, rapports.
    });
});
