# Architecture de DOUK BUSINESS

Ce document fixe les règles de construction de l'ERP. **Chaque nouvelle phase les applique.**
Une partie est vérifiée automatiquement par `tests/Unit/ArchitectureTest.php`.

## 1. Vue d'ensemble

```
Requête HTTP (web ou API mobile)
   │
   ▼
Middlewares   auth → active (compte non suspendu) → company (entreprise active) → chargement des modèles
   │
   ▼
FormRequest   valide les données ET vérifie l'autorisation (via la Policy)
   │
   ▼
Contrôleur    mince : appelle une Action / un Service, renvoie une vue ou une Resource API
   │
   ▼
Action        un cas d'usage métier (CreateCompany, AddMember, SaveProduct…)
   │          règles métier → BusinessRuleException ; transactions ici
   ▼
Services      briques partagées : StockService, SequenceService, ActivityLogger, AuthService
   │
   ▼
Modèles       Eloquent + traits BelongsToCompany (isolation) et RecordsActivity (audit)
```

## 2. Dossiers

| Dossier | Rôle |
|---|---|
| `app/Actions/<Module>/` | Un cas d'usage = une classe. Contient les règles métier et les transactions. |
| `app/Services/` | Logique réutilisable par plusieurs Actions (stock, numérotation, audit, authentification). |
| `app/Queries/` | Requêtes de recherche/filtre partagées web + API (ex. `ProductSearch`). |
| `app/Http/Controllers/<Module>/` | Contrôleurs web minces. `Api/V1/` pour l'API mobile. |
| `app/Http/Requests/<Module>/` | Validation + autorisation. `Concerns/NormalizesNumbers` pour « 12 500 » / « 40,5 ». |
| `app/Http/Resources/` | Format JSON de l'API (une Resource par modèle exposé). |
| `app/Policies/` | Une Policy par modèle. Les données d'entreprise héritent de `CompanyResourcePolicy`. |
| `app/Enums/` | Valeurs fixes : rôles, permissions, types de mouvement, types de numérotation… |
| `app/Models/Concerns/` | `BelongsToCompany`, `RecordsActivity`. |
| `app/Support/` | `CurrentCompany` (entreprise active), `Format` (nombres, montants). |
| `app/View/Composers/` | Données des gabarits (menu, sélecteur d'entreprise). |
| `config/navigation.php` | Menu principal (une ligne par entrée, avec sa permission). |
| `config/douk.php` | Paramètres de l'application (devises, stock négatif, jetons API…). |
| `routes/web/<module>.php` | Routes web par module. `routes/api.php` pour l'API v1. |
| `docs/` | Documentation technique. |

## 3. Multi-entreprises (isolation des données)

- Toute table métier possède `company_id` et son modèle utilise **`BelongsToCompany`** :
  - les requêtes sont automatiquement filtrées sur l'entreprise active ;
  - `company_id` est rempli automatiquement à la création.
- L'entreprise active est fixée par le middleware **`company`** (web : choix de l'utilisateur ; API : en-tête `X-Company-Id`).
  Il s'exécute **avant** le chargement des modèles depuis l'URL : un identifiant d'une autre entreprise renvoie 404.
- Les règles de validation `exists` / `unique` filtrent toujours par `company_id`.
- Les Policies revérifient que l'enregistrement appartient à l'entreprise active (défense en profondeur).
- Requête volontairement globale (super administrateur, tâches système) : `Model::withoutGlobalScope('company')`.

## 4. Autorisations

- **Rôle par entreprise** (`CompanyRole`) → liste de **permissions** (`Permission`).
- Un modèle d'entreprise = une Policy qui déclare sa permission de lecture et d'écriture :

```php
class InvoicePolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission { return Permission::SalesView; }
    protected function managePermission(): Permission { return Permission::SalesManage; }
}
```

- Dans les contrôleurs : `$this->authorize('update', $invoice)`. Dans les FormRequest : `$this->user()->can(...)`.
- Dans les vues : `@can('update', $invoice)` ou, pour le menu, la clé `permission` de `config/navigation.php`.
- Le super administrateur passe toutes les vérifications (`Gate::before`).

## 5. Règles métier

- Toute règle qui empêche une opération lève **`BusinessRuleException`** (message en français, champ facultatif).
  Affichage automatique : sous le champ du formulaire (web) ou réponse 422 (API).
- Pas de `DB::transaction` ni de `->validate()` dans les contrôleurs (vérifié par les tests).

## 6. Numérotation des documents

- `SequenceService::next($company, SequenceType::X)` : compteur par entreprise, verrouillé en base (`SELECT … FOR UPDATE`) :
  **aucun doublon même avec plusieurs caisses simultanées**.
- Remise à zéro annuelle possible (`TR-2026-00001`) : à utiliser pour factures, avoirs, bons.
- Reprise de données existantes : `ensureAtLeast()` aligne le compteur sur le dernier numéro importé.
- Nouveau document → ajouter un cas à l'enum `SequenceType` (préfixe + remise annuelle).

## 7. Journal d'audit

- Le trait **`RecordsActivity`** sur un modèle journalise création, modification (valeurs avant/après) et suppression,
  avec l'utilisateur, l'entreprise et l'adresse IP. Le journal n'est ni modifiable ni supprimable.
- Champs exclus : mots de passe, jetons, horodatages ; liste complémentaire via `$auditExclude`.
- Libellés : `lang/fr/models.php` (types) et `lang/fr/attributes.php` (champs).
- Page « Journal d'audit » : permission `audit.view` (propriétaire, administrateur, gérant, comptable).

## 8. Stock

- **Toute** variation de stock passe par `StockService` (verrou, contrôle du stock négatif, historique avec solde).
  Les ventes l'appellent avec le paramètre `$source` (le bon de livraison) : chaque mouvement est relié à son document.
- Les mouvements de stock sont immuables : une erreur se corrige par un mouvement inverse ou un inventaire.

## 8 bis. Documents de vente

- Devis et commandes partagent la table `sales` (colonne `type`) et l'Action `SaveSale` ; les états sont dans `SaleStatus`
  et les transitions dans `ChangeSaleStatus` (une méthode par action, refus par `BusinessRuleException`).
- Les montants sont **toujours recalculés côté serveur** par `SaleCalculator` (les totaux envoyés par le navigateur sont ignorés).
- Un document confirmé n'est plus modifiable ; une erreur se corrige par annulation (et annulation des livraisons).
- Lignes (`sale_lines`, `delivery_lines`) : pas de `company_id`, elles sont rattachées à l'entreprise par leur document.

## 8 ter. Achats et factures

- Tout document à lignes (devis, commande, commande fournisseur, facture) écrit ses lignes par `DocumentLines::sync()`
  (calcul serveur des totaux) et valide ses lignes avec le trait `ValidatesDocumentLines` ; l'éditeur de lignes est la vue
  partagée `documents._lines_editor` (`priceField` = `sale_price` ou `purchase_price`).
- `invoices` regroupe factures clients, avoirs et factures fournisseurs (`InvoiceKind`). `InvoicePolicy` choisit les permissions
  ventes ou achats selon la nature : `authorize('viewAny', [Invoice::class, InvoiceKind::Supplier])`.
- Brouillon sans numéro ; `IssueInvoice` attribue le numéro **dans la transaction** (un échec n'en consomme pas) ;
  une facture émise est figée et s'annule par `CancelInvoice` (avoir imputé, remise en stock si `stock_moved`).
- Réceptions : `ReceivePurchaseOrder` (entrée au coût net, mise à jour du prix d'achat) ; annulation = sortie inverse.
- Trésorerie : `RecordPayment` (règlements imputés, recettes / dépenses), `TransferFunds` (deux opérations liées),
  `CancelPayment` (jamais de suppression) ; `InvoiceBalance::refresh()` recalcule `amount_paid` et l'état d'une facture
  à partir de ses imputations validées. Montant dans la devise du compte + `exchange_rate` + `amount_company`.
- Données de démonstration : un seeder idempotent par module, appelés par `DemoModulesSeeder` (lancé par l'installeur).

## 8 quater. Comptabilité et RH

- `Services\Accounting\Ledger` : `setUp()` crée plan comptable (`Support\Syscohada`) et journaux manquants ; `post()` refuse
  toute écriture déséquilibrée et numérote (EC) ; `reverse()` contre-passe. `JournalEntry` / `JournalLine` lèvent une
  `LogicException` à toute modification ou suppression.
- `Services\Accounting\AutoPosting` : une écriture par document source (morph `source`), garde anti-doublon
  (`alreadyPosted` ignore les écritures contre-passées) ; appelé par `IssueInvoice`, `CancelInvoice`, `RecordPayment`,
  `TransferFunds`, `CancelPayment`, `SaveTreasuryAccount` et `Payroll`. Toute nouvelle opération financière doit l'appeler
  dans sa transaction.
- `douk:accounting-backfill` : rattrapage idempotent des documents antérieurs (lancé à chaque mise à jour).
- RH : `Actions\HR\ManageLeave` (jours ouvrables lundi-samedi, solde, chevauchements) et `Actions\HR\Payroll`
  (`compute`, `prepare`, `confirm`, `pay` → opération de trésorerie `salary_payment`, `cancel`).

## 8 quinquies. Rapports

- `Services\Reports\BusinessReports` concentre les requêtes d'agrégation (toujours filtrées sur `CurrentCompany`),
  compatibles SQLite / MySQL / PostgreSQL (`monthExpression`). Chiffre d'affaires = factures clients émises − avoirs.
- `Reports\ReportController` : une action par rapport, `?export=csv` pour l'export ; accès = `reports.view` + permission du module.
- Graphiques : composant `<x-bar-chart>` (`App\View\Components\BarChart`), SVG rendu côté serveur, sans JavaScript.

## 9. API mobile

- Versionnée (`/api/v1`), authentification Sanctum (jeton Bearer), entreprise via `X-Company-Id`.
- Les réponses passent par des **Resources** (`app/Http/Resources`) ; les recherches par les classes de `app/Queries`
  pour rester identiques au web.

## 9 bis. Exploitation

- Commandes : `douk:backup` (sauvegarde SQL compressée, `App\Services\Backup\DatabaseBackup`, sans outil externe),
  `douk:check` (contrôle de production, code de sortie 1 si un point bloquant échoue),
  `douk:accounting-backfill` (écritures manquantes, idempotent).
- Tâches planifiées dans `routes/console.php` ; paramètres dans `config/douk.php` (`backup.*`).
- Les sauvegardes ne sont accessibles qu'au super administrateur (gate `manage-backups`), nom de fichier validé.

## 10. Base de données

- **Migrations non destructives** : `Schema::hasTable` / `hasColumn` avant création, jamais de suppression de données.
- Montants : `decimal(15,2)`. Quantités : `decimal(15,3)`.
- Historique (mouvements, audit, connexions) : jamais modifié ni supprimé.
- Suppression des données métier : suppression logique (`SoftDeletes`) ou désactivation (`is_active`).

## 11. Tests et qualité

- `php artisan test` : tests fonctionnels par module + tests d'architecture.
- Intégration continue GitHub (`.github/workflows/tests.yml`) : PHP 8.3 et 8.4, **MySQL 8.4** et SQLite, style vérifié par Pint.
- Chaque phase livre ses tests, y compris l'isolation entre entreprises.

## 12. Ajouter un module (exemple : Ventes, phase 4)

1. Migration(s) avec `company_id` → modèles avec `BelongsToCompany` et `RecordsActivity`.
2. Permissions dans `Permission` et leur attribution dans `CompanyRole::permissions()`.
3. Policy héritant de `CompanyResourcePolicy`.
4. FormRequests, Actions (règles métier, transactions, appel à `StockService` / `SequenceService`).
5. Contrôleurs minces + `routes/web/sales.php` (inclus dans `routes/web.php`).
6. Vues dans `resources/views/sales/` avec les composants `x-input`, `x-select`, `x-page-header`…
7. Entrée dans `config/navigation.php`, libellés dans `lang/fr/models.php`.
8. Resources + routes API si l'application mobile en a besoin.
9. Tests : fonctionnels, permissions, isolation entre entreprises.
