# DOUK BUSINESS

ERP professionnel multi-entreprises : entreprises, utilisateurs, produits et stocks, ventes et achats, finances, comptabilité, ressources humaines et rapports.

**Technologies** : Laravel 13, PHP 8.3+, MySQL 8, HTML/CSS/JavaScript natifs (sans build), API Laravel Sanctum pour les applications mobiles.

## Avancement

| Phase | Module | État |
|---|---|---|
| 1 | Architecture, authentification et sécurité | ✅ Livrée |
| 2 | Multi-entreprises et permissions | ✅ Livrée |
| 3 | Produits, catégories et stocks | ✅ Livrée |
| 4 | Clients, fournisseurs et ventes | ✅ Livrée |
| 5 | Achats et facturation | ✅ Livrée |
| 6 | Caisse, banques et multidevises | ✅ Livrée |
| 7 | Comptabilité et ressources humaines | ✅ Livrée |
| 8 | Tableau de bord et rapports | ✅ Livrée |
| 9 | API et interface mobile | ✅ Livrée |
| 10 | Tests, sauvegardes et hébergement | ✅ Livrée |

## Installation rapide sous Windows (Laravel Herd)

1. Dans un terminal : `cd $HOME\Herd` puis `git clone https://github.com/bakrdou90-ui/douk-business.git`
2. Double-cliquer sur **`installer-windows.bat`** dans le dossier `douk-business`.

Le script installe les dépendances, crée une base de test SQLite propre au projet (aucune autre base n'est touchée),
ajoute l'entreprise « Douk Démo » et ouvre `http://douk-business.test`
(connexion `admin@douk.test` / `Admin12345`, à changer dans *Mon profil*). Il peut être relancé sans risque.

## Installation (nouvelle installation)

```bash
git clone https://github.com/bakrdou90-ui/DOUK-BUSINESS.git douk-business
cd douk-business
composer install
cp .env.example .env
php artisan key:generate
```

Créez la base MySQL `douk_business` (utf8mb4), renseignez `DB_*` et `SUPER_ADMIN_*` dans `.env`, puis :

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

Facultatif, pour découvrir l'application avec une entreprise de démonstration (« Douk Démo », 8 produits, 2 dépôts) :

```bash
php artisan db:seed --class=DemoSeeder
```

Ouvrez http://localhost:8000 et connectez-vous avec le compte super administrateur.

## Mise à jour d'une base existante

Les migrations de la phase 1 sont **non destructives** : elles ajoutent seulement des colonnes et des tables manquantes, sans toucher aux données. Toujours sauvegarder avant :

```bash
mysqldump -u root -p douk_business > sauvegarde-$(date +%F).sql
php artisan migrate
```

Le seeder ne modifie jamais un compte existant.

## Contenu de la phase 1

- **Authentification web** : connexion, « rester connecté », déconnexion, mot de passe oublié/réinitialisation par e-mail.
- **Sécurité** :
  - blocage après 5 tentatives échouées (par e-mail + IP), limite globale par IP sur les routes sensibles ;
  - régénération de session à la connexion, sessions chiffrées, protection CSRF ;
  - comptes suspendus déconnectés immédiatement (web et API) ;
  - journal des connexions (`login_activities`) : réussites, échecs, blocages ;
  - en-têtes HTTP de sécurité (CSP, X-Frame-Options, HSTS en HTTPS…) ;
  - politique de mot de passe (renforcée en production), jetons API révoqués après réinitialisation ;
  - réponse identique pour « mot de passe oublié », que l'adresse existe ou non.
- **Rôle super administrateur** (accès total via `Gate::before`).
- **API v1** (Sanctum) :
  - `POST /api/v1/auth/login` — `email`, `password`, `device_name` → jeton Bearer (30 jours par défaut)
  - `GET /api/v1/auth/me`
  - `POST /api/v1/auth/logout`
- **Interface** responsive : barre latérale (menu mobile), tableau de bord, pages d'erreur en français.
- **Tests automatiques** : tests automatiques, validés sur MySQL 8.4 et SQLite.

## Contenu de la phase 2 — Multi-entreprises et permissions

- **Entreprises** : création (super administrateur), fiche complète (NIF, RCCM, coordonnées, devise), activation/désactivation sans perte de données.
- **Changement d'entreprise** en un clic depuis l'en-tête ; chaque utilisateur ne voit que ses entreprises.
- **Isolation des données** : chaque table métier porte `company_id` et est filtrée automatiquement (trait `BelongsToCompany`). Un produit d'une autre entreprise renvoie « 404 ».
- **7 rôles par entreprise** : Propriétaire, Administrateur, Gérant, Comptable, Vendeur, Magasinier, Lecture seule. Un même utilisateur peut avoir un rôle différent dans chaque entreprise. La matrice des permissions est visible dans « Membres et rôles ».
- **Membres** : ajout par e-mail (création du compte + lien pour choisir le mot de passe), changement de rôle, désactivation, retrait. Protections : au moins un propriétaire actif, seul un propriétaire nomme un propriétaire, on ne peut pas se retirer soi-même.
- **Administration des comptes** (super administrateur) : création, modification, suspension (révoque aussi les jetons mobiles).

## Contenu de la phase 3 — Produits, catégories et stocks

- **Produits et services** : référence automatique (PRD-00001) ou manuelle, code-barres, catégorie, unité, prix d'achat/vente, TVA, seuil d'alerte, stock initial. Les services ne sont pas suivis en stock.
- **Catégories** avec catégorie parente.
- **Dépôts / magasins** : un « Dépôt principal » est créé automatiquement pour chaque entreprise.
- **Mouvements de stock** : entrées, sorties, inventaires (quantité comptée → écart calculé), transferts entre dépôts. Stock négatif interdit par défaut. Historique non modifiable (qui, quand, solde après mouvement).
- **Tableau de bord** : produits actifs, alertes de stock bas, valeur du stock, derniers mouvements.
- **API mobile** : `GET /api/v1/companies`, puis avec l'en-tête `X-Company-Id` : `GET /api/v1/products?q=…` (recherche nom, référence, code-barres) et `GET /api/v1/products/{id}` (stock par dépôt).
- Saisie des nombres à la française acceptée (`12 500`, `40,5`) ; affichage `1 500 XOF`.

## Contenu de la phase 4 — Clients, fournisseurs et ventes

- **Clients et fournisseurs** : code automatique (CLI-00001, FRN-00001), coordonnées, NINEA / NIF, délai de paiement,
  plafond de crédit (clients), recherche (nom, téléphone, e-mail, NINEA), export Excel. Un client ayant des documents se désactive au lieu d'être archivé.
- **Devis** (DEV-2026-00001) : lignes produits ou lignes libres, remise et TVA par ligne, totaux calculés en direct et
  recalculés par le serveur ; brouillon → envoyé → accepté / refusé → **transformé en commande** en un clic ; duplication.
- **Commandes clients** (CMD-2026-00001) : confirmation (la commande n'est plus modifiable), puis **livraisons totales ou partielles**.
- **Bons de livraison** (BL-2026-00001) : le stock sort automatiquement du dépôt choisi (stock disponible affiché),
  livraison impossible au-delà du reste à livrer ou du stock ; annulation d'un bon = remise en stock.
- **Impression / PDF** des devis, bons de commande et bons de livraison au format A4, avec le montant **en toutes lettres**
  (« Arrêté le présent devis à la somme de … francs CFA »).
- **Tableau de bord** : commandes du mois, commandes à livrer, devis en cours, dernières ventes ; pastille « à livrer » dans le menu.
- **API mobile** : `GET/POST /api/v1/customers`, `GET /api/v1/customers/{id}`, `GET /api/v1/sales?type=quote|order`, `GET /api/v1/sales/{id}`.
- Permissions : vendeur (ventes), magasinier (stocks, lecture des fournisseurs), comptable et lecture seule (consultation).

## Contenu de la phase 5 — Achats et facturation

- **Commandes fournisseurs** (BCF-2026-00001) : mêmes lignes que les ventes (prix proposé = dernier prix d'achat),
  brouillon → confirmée → **réceptions totales ou partielles** ; impression du bon de commande.
- **Bons de réception** (BR-2026-00001) : le stock entre dans le dépôt choisi au **coût net** de la ligne (remise déduite),
  et le prix d'achat du produit est mis à jour ; annulation d'un bon = sortie du stock (refusée si le stock a déjà été vendu).
- **Factures clients** (FAC-2026-00001) : depuis une commande (bouton « Facturer », une facture par commande) ou en
  **vente comptoir** (le stock sort du dépôt choisi à l'émission). Brouillon sans numéro, modifiable et supprimable ;
  à l'émission : numéro définitif sans trou, échéance calculée selon le délai de paiement du client, facture figée.
- **Avoirs** (AV-2026-00001) : une facture émise non payée s'annule par un avoir du même montant ; le stock sorti est remis en place.
- **Factures fournisseurs** (FF-2026-00001) : saisie avec le n° de facture du fournisseur, depuis une commande ou directement.
- Suivi des **restes à encaisser / à payer** et des factures **en retard** (pastille dans le menu, filtre « En retard »), sur les fiches clients et fournisseurs.
- Impression A4 des factures et avoirs avec le montant en toutes lettres ; exports Excel.

## Contenu de la phase 6 — Caisse, banques et multidevises

- **Comptes de trésorerie** : caisses, comptes bancaires et mobile money (Wave, Orange Money), chacun dans sa devise,
  avec solde d'ouverture. Chaque entreprise reçoit une « Caisse principale » (les entreprises existantes aussi, sans autre changement).
- **Encaissements clients / paiements fournisseurs** (ENC-2026-00001, DEC-2026-00001) imputés sur les factures :
  au choix facture par facture, ou automatiquement sur les plus anciennes ; la facture passe « payée en partie » puis « payée ».
  Bouton « Encaisser » sur chaque facture ; reçu imprimable avec le montant en lettres.
- **Recettes et dépenses diverses** classées par catégories (loyer, électricité, transport…, personnalisables).
- **Virements entre comptes** (VIR-2026-00001), y compris entre devises (montant reçu saisi ou calculé).
- **Multidevises** : taux de change datés (1 EUR = 655,957 XOF…), chaque opération garde son taux et sa contre-valeur en monnaie de l'entreprise.
- **Relevé de compte** par période avec solde progressif, export Excel ; une caisse ou un compte mobile money ne peut pas passer en négatif
  (un compte bancaire peut être à découvert) ; une opération ne se supprime pas, elle s'annule (les factures redeviennent dues).
- **Soldes clients / fournisseurs** : reste dû, part échue, plus ancienne échéance, bouton « Encaisser » / « Payer ».
- **Plafond de crédit** : une commande ne peut pas être confirmée si elle fait dépasser le plafond du client.

## Contenu de la phase 7 — Comptabilité SYSCOHADA et ressources humaines

- **Plan comptable SYSCOHADA révisé** créé pour chaque entreprise (classes 1 à 8), sous-comptes personnalisables (ex. 5211 Banque CBAO).
- **Écritures automatiques** (EC-2026-00001), sans ressaisie :
  factures clients (411 / 701-706 / 443), avoirs, factures fournisseurs (601-605 / 445 / 401), encaissements et paiements
  (571 caisse, 521 banque, 552 mobile money), dépenses et recettes selon leur catégorie, virements, soldes d'ouverture, paie.
- **Journaux** VT, AC, CA, BQ, PA, OD ; **écritures manuelles** (opérations diverses) avec contrôle débit = crédit en direct.
- Une écriture est **immuable** : on la corrige par une contre-passation (annuler une facture, un règlement ou un bulletin
  contre-passe automatiquement son écriture).
- **Grand livre** (solde progressif) et **balance générale** (soldes initiaux, mouvements, soldes finaux), exports Excel.
- **Personnel** : fiches employés (matricule EMP-00001), contrat, salaire, coordonnées, n° IPRES/CSS.
- **Congés et absences** : jours ouvrables calculés, solde de congés payés (2 j/mois par défaut), chevauchements interdits,
  approbation / refus / annulation, liste des absents du jour.
- **Paie** : bulletins du mois préparés en un clic, cotisations paramétrables (IPRES, CSS, CFCE… valeurs Sénégal par défaut, plafonds),
  primes, indemnités, avances ; validation (BP-2026-00001, écriture de paie), paiement depuis la caisse ou la banque,
  bulletin imprimable, livre de paie exportable.
- Mise à jour : la commande `php artisan douk:accounting-backfill` (lancée par l'installeur) comptabilise les factures et
  règlements déjà enregistrés, une seule fois.

## Contenu de la phase 8 — Tableau de bord et rapports

- **Tableau de bord** : trésorerie disponible, créances clients (dont en retard), dettes fournisseurs, graphiques du chiffre d'affaires
  sur 12 mois et des encaissements / décaissements sur 6 mois (chaque bloc n'apparaît qu'avec la permission du module).
- **Rapports** (menu « Rapports », permission « Voir les rapports ») filtrables par période (ce mois, mois dernier, trimestre, année…)
  et exportables vers Excel :
  ventes par client / produit / mois, marges par produit, achats par fournisseur / mois, balance âgée clients et fournisseurs
  (non échu, 30, 60, 90 jours et plus), valorisation du stock par dépôt et catégorie, flux de trésorerie mensuels et dépenses
  par catégorie, compte de résultat simplifié issu de la comptabilité.
- Graphiques SVG générés par le serveur (aucune bibliothèque externe, compatibles avec la politique de sécurité du contenu),
  détail au survol de chaque colonne.

## Contenu de la phase 9 — API et mobile

- **API v1 complète** pour les applications mobiles (documentation : [docs/API.md](docs/API.md)) :
  tableau de bord, produits, dépôts et mouvements de stock, clients, devis et commandes (création, confirmation,
  annulation, facturation), factures (émission), comptes de trésorerie, encaissements et dépenses.
  Mêmes règles et permissions que l'interface web ; isolation stricte par entreprise (`X-Company-Id`).
- **Application installable (PWA)** : icône sur l'écran d'accueil (Android, iPhone, ordinateur), raccourcis
  « Nouvelle commande » / « Encaisser », page hors connexion ; aucune donnée d'entreprise conservée sur l'appareil.

## Recherche globale

Barre de recherche en haut de chaque page (raccourci clavier `/`) : clients, fournisseurs, produits, devis et commandes,
factures, paiements et personnel de l'entreprise active, selon les droits de l'utilisateur. Les résultats apparaissent pendant la saisie (flèches ↑ ↓ puis Entrée) ; un seul résultat ouvre directement la fiche.

## Contenu de la phase 10 — tests, sauvegardes et hébergement

- **Sauvegardes automatiques** de la base (MySQL ou SQLite) chaque nuit à 02:15, compressées (`.sql.gz`),
  les 14 plus récentes conservées (`BACKUP_TIME`, `BACKUP_KEEP`, `BACKUP_PATH` dans `.env`).
  Manuellement : `php artisan douk:backup`.
- Page **Sauvegardes** (super administrateur) : créer, télécharger, supprimer une sauvegarde.
- **Contrôle de production** : `php artisan douk:check` vérifie la configuration (débogage, HTTPS, cookies sécurisés,
  e-mails, base de données et migrations, droits d’écriture, sauvegardes récentes).
- Tâches planifiées : sauvegarde, purge des jetons API expirés et des liens de réinitialisation.
- Guides : **[docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md)** (serveur VPS Ubuntu, hébergement mutualisé, mise à jour,
  restauration) et **[docs/SECURITE.md](docs/SECURITE.md)** (mesures en place et liste de contrôle).
- Suite de tests complète exécutée sur SQLite et MySQL 8 (intégration continue GitHub).

### Mettre à jour une installation existante (Windows / Herd)

```
cd $HOME\Herd\douk-business-v2
git pull
.\installer-windows.bat
```

Le script conserve votre fichier `.env` et vos données, ajoute les nouvelles tables (`php artisan migrate`)
et complète l'entreprise « Douk Démo » avec les exemples de chaque nouveau module (aucune autre entreprise n'est modifiée).

## Finitions (avant la phase 4)

- **Mon profil** : modifier nom, e-mail, téléphone ; changer le mot de passe ; fermer les autres sessions ; déconnecter un appareil mobile.
- **Fuseau horaire par entreprise** (par défaut `Africa/Dakar`) : toutes les dates sont affichées à l'heure locale de l'entreprise.
- **Import / export CSV (Excel)** des produits : modèle téléchargeable, rapport d'erreurs ligne par ligne, import « tout ou rien ». Export des mouvements de stock avec les filtres actifs.
- **Listes** : tri par colonne (nom, référence, prix, stock), choix 20 / 50 / 100 lignes par page.
- **Mobile** : les tableaux deviennent des fiches lisibles sur téléphone.
- **Tableau de bord** : guide de démarrage pour une nouvelle entreprise ; pastille « stock bas » dans le menu.
- Messages refermables, protection contre le double envoi des formulaires, accessibilité clavier, impression propre.

## Architecture (refonte avant la phase 4)

Les règles de construction sont décrites dans **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)** :
couche Actions, une Policy par modèle, exceptions métier, numérotation verrouillée (factures sans doublon),
journal d'audit automatique, Resources API, menu configurable, routes par module, tests d'architecture,
intégration continue GitHub sur MySQL 8.4.

## Structure

```
app/
  Actions/               logique métier par module (Company, Inventory, Sales, Purchases, Finance, HR…)
  Console/Commands/      douk:backup, douk:check, douk:accounting-backfill
  Enums/                 statuts, rôles, permissions, types de documents et de mouvements
  Exceptions/            BusinessRuleException (règles métier → message utilisateur)
  Http/Controllers/      Auth/, Account/, Admin/, Company/, Inventory/, Sales/, Purchases/, Invoicing/, Finance/, Accounting/, HR/, Reports/, Api/V1/
  Http/Middleware/       SecurityHeaders, EnsureUserIsActive, SetLocale, SetCurrentCompany
  Http/Requests/         validation des formulaires par module
  Http/Resources/        format JSON de l'API
  Models/                modèles ; Concerns/ : BelongsToCompany (isolation), RecordsActivity (audit)
  Policies/              une Policy par modèle (base CompanyResourcePolicy)
  Queries/               recherches partagées web + API
  Services/              Auth, Stock, Sequence, comptabilité (Ledger, AutoPosting), Reports, Backup…
  Support/               CurrentCompany (entreprise active), Format (dates, nombres, montants)
  View/                  composants (graphiques SVG) et composers (menu)
config/douk.php          paramètres de l'application (sauvegardes, jetons API…)
config/navigation.php    menu principal et permissions associées
docs/                    ARCHITECTURE.md, API.md, DEPLOIEMENT.md, SECURITE.md
lang/fr/                 traductions françaises
public/                  css, js, icônes, manifest et service worker (aucune compilation)
resources/views/         layouts, composants + un dossier par module
routes/web/              routes par module ; routes/api.php (API v1) ; routes/console.php (tâches planifiées)
scripts/                 installateur Windows
tests/Feature, tests/Unit
```

## Tests

```bash
php artisan test
```

## Production

Le guide complet est dans **[docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md)** ; la liste de contrôle de sécurité dans
**[docs/SECURITE.md](docs/SECURITE.md)**. En résumé :

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan douk:check
```

Puis activer la tâche cron `* * * * * php /chemin/artisan schedule:run` (sauvegardes et nettoyages automatiques).
