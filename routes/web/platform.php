<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Company\CompanyController;
use Illuminate\Support\Facades\Route;

// Entreprises : accessibles même sans entreprise active (pour en choisir une).
Route::resource('companies', CompanyController::class)->except(['show', 'destroy']);
Route::post('/companies/{company}/switch', [CompanyController::class, 'switch'])->name('companies.switch');

// Administration de la plateforme (super administrateur).
Route::prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
});
