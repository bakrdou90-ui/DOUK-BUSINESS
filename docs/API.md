# API DOUK BUSINESS — version 1

API REST JSON destinée aux applications mobiles (vendeurs, magasiniers, gérants) et aux intégrations.
Toutes les règles de l'interface web s'appliquent (permissions du rôle, stock jamais négatif, plafond de crédit,
numérotation sans trou, écritures comptables automatiques).

- **Adresse de base** : `https://votre-domaine/api/v1`
- **Format** : JSON (`Accept: application/json`), dates `AAAA-MM-JJ`, montants en nombres décimaux.
- **Limite** : 60 requêtes par minute et par utilisateur ; 10 tentatives de connexion par minute et par adresse IP.

## 1. Authentification

```http
POST /api/v1/auth/login
Content-Type: application/json

{ "email": "vendeur@exemple.sn", "password": "••••••••", "device_name": "Téléphone Awa" }
```

Réponse :

```json
{ "token": "12|Xyz…", "token_type": "Bearer", "expires_at": "2027-01-10T09:00:00+00:00", "user": { "id": 3, "name": "Awa" } }
```

Envoyez ensuite le jeton dans chaque requête : `Authorization: Bearer 12|Xyz…`.

| Méthode | Chemin | Rôle |
|---|---|---|
| GET | `/auth/me` | utilisateur connecté |
| POST | `/auth/logout` | révoque le jeton de l'appareil |
| GET | `/companies` | entreprises accessibles et rôle dans chacune |

Le jeton expire après 30 jours (`API_TOKEN_DAYS`). Un compte suspendu ou une réinitialisation de mot de passe révoque les jetons.

## 2. Choix de l'entreprise

Toutes les routes suivantes exigent l'en-tête **`X-Company-Id`** (identifiant obtenu par `GET /companies`).
Sans en-tête, ou pour une entreprise dont l'utilisateur n'est pas membre : `403`.

## 3. Ressources

Les listes sont paginées (`?page=2&per_page=50`, maximum 200) et renvoient `data`, `links` et `meta`.

### Tableau de bord

| GET | `/dashboard` | indicateurs selon les permissions : stock bas, CA du mois, créances, retards, dettes, trésorerie, CA sur 12 mois |
|---|---|---|

### Produits et stock

| Méthode | Chemin | Paramètres / corps |
|---|---|---|
| GET | `/products` | `q` (nom, référence, code-barres), `category`, `filter=low` |
| GET | `/products/{id}` | détail avec le stock par dépôt |
| GET | `/warehouses` | dépôts actifs |
| GET | `/stock-movements` | `product_id`, `warehouse_id` |
| POST | `/stock-movements` | `product_id`, `warehouse_id`, `type` (`in` entrée, `out` sortie, `adjustment` inventaire), `quantity`, `unit_cost`, `reference`, `note` |

### Clients et ventes

| Méthode | Chemin | Paramètres / corps |
|---|---|---|
| GET | `/customers` | `q`, `include_inactive=1` |
| POST | `/customers` | `name`, `type`, `phone`, `email`, `address`, `city`, `tax_id`, `payment_terms`, `credit_limit` |
| GET | `/customers/{id}` | |
| GET | `/sales` | `type` (`quote`, `order`), `status`, `customer_id` |
| POST | `/sales` | `type` (`quote` par défaut, ou `order`), `customer_id`, `issued_on`, `due_on`, `warehouse_id`, `customer_reference`, `notes`, `lines[]` |
| GET | `/sales/{id}` | détail avec les lignes |
| POST | `/sales/{id}/confirm` | confirme une commande (refus 422 si le plafond de crédit est dépassé) |
| POST | `/sales/{id}/cancel` | annule le devis ou la commande |
| POST | `/sales/{id}/invoice` | crée la facture brouillon de la commande |

Une ligne : `{ "product_id": 12, "description": "Savon", "quantity": 10, "unit_price": 500, "discount_rate": 0, "tax_rate": 18 }`
(`product_id` facultatif pour une ligne libre).

### Factures clients

| Méthode | Chemin | Paramètres |
|---|---|---|
| GET | `/invoices` | `status` (`open`, `overdue`, `draft`, `issued`, `partially_paid`, `paid`, `cancelled`), `customer_id` |
| GET | `/invoices/{id}` | détail, `balance` = reste à payer |
| POST | `/invoices/{id}/issue` | émet la facture (numéro FAC-AAAA-NNNNN, échéance, écriture comptable) |

### Trésorerie

| Méthode | Chemin | Paramètres / corps |
|---|---|---|
| GET | `/treasury-accounts` | comptes actifs avec leur solde |
| GET | `/transaction-categories` | catégories de recettes (`in`) et dépenses (`out`) |
| GET | `/payments` | `kind`, `account_id`, `customer_id` |
| GET | `/payments/{id}` | détail avec les factures réglées |
| POST | `/payments` | voir ci-dessous |

Encaissement d'un client (imputé automatiquement sur ses factures les plus anciennes) :

```json
{ "kind": "customer_payment", "customer_id": 7, "treasury_account_id": 1, "paid_on": "2026-12-10", "amount": 5900, "method": "cash" }
```

Dépense : `{ "kind": "expense", "transaction_category_id": 4, "treasury_account_id": 1, "paid_on": "2026-12-10", "amount": 15000, "payee": "Taxi" }`.
Imputation manuelle : `"allocations": { "<id facture>": 3000 }`. Modes : `cash`, `mobile_money`, `bank_transfer`, `check`, `card`.

## 4. Erreurs

| Code | Signification |
|---|---|
| 401 | jeton absent, invalide ou expiré |
| 403 | permission insuffisante ou entreprise non autorisée |
| 404 | ressource inexistante **ou appartenant à une autre entreprise** |
| 422 | données invalides ou règle métier refusée |
| 429 | trop de requêtes |

Format d'une erreur 422 :

```json
{ "message": "Stock insuffisant : 12 disponibles.", "errors": { "quantity": ["Stock insuffisant : 12 disponibles."] } }
```

## 5. Exemple complet (vente terrain)

1. `POST /auth/login` → jeton ;
2. `GET /companies` → `X-Company-Id: 1` ;
3. `GET /products?q=savon`, `GET /customers?q=kiosque` ;
4. `POST /sales` (`type=order`) → `POST /sales/{id}/confirm` → `POST /sales/{id}/invoice` → `POST /invoices/{id}/issue` ;
5. `POST /payments` (`customer_payment`) → la facture passe « payée » ;
6. `POST /auth/logout` à la déconnexion de l'appareil.

## 6. Application installable (PWA)

L'interface web s'installe sur Android, iPhone et ordinateur (« Ajouter à l'écran d'accueil » / « Installer l'application ») :
manifeste `public/manifest.webmanifest`, service worker `public/sw.js`. Par confidentialité, seuls les fichiers statiques
sont mis en cache ; sans connexion, une page d'information s'affiche. L'installation exige HTTPS (ou `localhost`).
