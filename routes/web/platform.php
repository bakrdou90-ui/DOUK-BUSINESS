<?php

use App\Http\Controllers\Account\ProfileController;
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

// Mon profil
Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
    Route::get('/', 'edit')->name('edit');
    Route::put('/', 'update')->name('update');
    Route::put('/password', 'password')->name('password');
    Route::delete('/sessions', 'closeSessions')->name('sessions.destroy');
    Route::delete('/tokens/{token}', 'revokeToken')->name('tokens.destroy');
});
