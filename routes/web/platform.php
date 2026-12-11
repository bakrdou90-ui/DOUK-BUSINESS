<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Company\CompanyController;
use Illuminate\Support\Facades\Route;

// Entreprises : accessibles même sans entreprise active (pour en choisir une).
Route::resource('companies', CompanyController::class)->except(['show', 'destroy']);
Route::post('/companies/{company}/switch', [CompanyController::class, 'switch'])->name('companies.switch');

// Administration de la plateforme (super administrateur).
Route::prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->except(['show', 'destroy']);

    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('/backups/{name}', [BackupController::class, 'download'])->name('backups.download')->where('name', 'douk-[0-9-]+\\.sql\\.gz');
    Route::delete('/backups/{name}', [BackupController::class, 'destroy'])->name('backups.destroy')->where('name', 'douk-[0-9-]+\\.sql\\.gz');
});

// Mon profil
Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
    Route::get('/', 'edit')->name('edit');
    Route::put('/', 'update')->name('update');
    Route::put('/password', 'password')->name('password');
    Route::delete('/sessions', 'closeSessions')->name('sessions.destroy');
    Route::delete('/tokens/{token}', 'revokeToken')->name('tokens.destroy');
});
