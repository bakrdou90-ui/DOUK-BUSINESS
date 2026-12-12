<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

/*
| Routes web. Chaque module a son fichier dans routes/web/ :
|   auth.php       connexion, mot de passe oublié (invités)
|   platform.php   entreprises, administration (connecté, sans entreprise active)
|   company.php    membres, journal d'audit (entreprise active)
|   inventory.php  produits, catégories, dépôts, stocks (entreprise active)
|   sales.php      clients, fournisseurs, devis, commandes, livraisons (entreprise active)
| Les phases suivantes ajoutent purchases.php, finance.php…
*/

Route::redirect('/', '/dashboard');

require __DIR__.'/web/auth.php';

Route::middleware(['auth', 'active'])->group(function () {
    require __DIR__.'/web/platform.php';

    Route::middleware('company')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/search', SearchController::class)->name('search');
        Route::get('/search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:120,1')->name('search.suggest');

        require __DIR__.'/web/company.php';
        require __DIR__.'/web/inventory.php';
        require __DIR__.'/web/sales.php';
        require __DIR__.'/web/purchases.php';
        require __DIR__.'/web/finance.php';
        require __DIR__.'/web/accounting.php';
        require __DIR__.'/web/hr.php';
        require __DIR__.'/web/reports.php';
    });
});
