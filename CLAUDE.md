# DOUK BUSINESS — consignes pour les assistants de code

ERP multi-entreprises en Laravel 13 / PHP 8.3+ / MySQL 8, interface HTML/CSS/JS natifs (pas de build front).

Avant toute modification, lire **docs/ARCHITECTURE.md** et respecter ses règles :
- données d'entreprise : trait `BelongsToCompany` + Policy héritant de `CompanyResourcePolicy` ;
- logique métier dans `app/Actions` ou `app/Services`, contrôleurs minces, validation dans des FormRequest ;
- règles métier → `BusinessRuleException` ; numérotation → `SequenceService` ; stock → `StockService` ;
- migrations non destructives (vérifier `hasTable` / `hasColumn`), jamais de perte de données ;
- interface et messages en français ; dates via `App\Support\Format` (fuseau de l'entreprise).

Commandes : `php artisan test` (tous les tests doivent passer), `vendor/bin/pint` (style).
