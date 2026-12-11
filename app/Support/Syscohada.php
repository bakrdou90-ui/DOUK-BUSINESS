<?php

namespace App\Support;

/**
 * Plan comptable SYSCOHADA révisé (comptes principaux utilisés par l'ERP).
 * Les entreprises peuvent ajouter leurs propres comptes (sous-comptes à 4 chiffres ou plus).
 */
class Syscohada
{
    // Comptes utilisés par les écritures automatiques
    public const CUSTOMERS = '411';

    public const SUPPLIERS = '401';

    public const SALES_GOODS = '701';

    public const SALES_SERVICES = '706';

    public const PURCHASES_GOODS = '601';

    public const PURCHASES_OTHER = '605';

    public const VAT_COLLECTED = '443';

    public const VAT_DEDUCTIBLE = '445';

    public const CASH = '571';

    public const BANK = '521';

    public const MOBILE_MONEY = '552';

    public const INTERNAL_TRANSFERS = '585';

    public const SALARIES = '661';

    public const SOCIAL_CHARGES = '664';

    public const STAFF_PAYABLE = '422';

    public const SOCIAL_BODIES = '431';

    public const TAX_WITHHELD = '447';

    public const STAFF_ADVANCES = '421';

    public const OPENING_BALANCES = '471';

    public const MISC_INCOME = '758';

    public const MISC_EXPENSE = '658';

    /** @var array<string, string> */
    public const ACCOUNTS = [
        '101' => 'Capital social',
        '106' => 'Réserves',
        '121' => 'Report à nouveau créditeur',
        '129' => 'Report à nouveau débiteur',
        '131' => 'Résultat net : bénéfice',
        '139' => 'Résultat net : perte',
        '162' => 'Emprunts auprès des établissements de crédit',
        '213' => 'Logiciels et sites internet',
        '231' => 'Bâtiments industriels, agricoles et commerciaux',
        '241' => 'Matériel et outillage',
        '244' => 'Matériel et mobilier de bureau',
        '245' => 'Matériel de transport',
        '284' => 'Amortissements du matériel',
        '311' => 'Marchandises',
        '401' => 'Fournisseurs',
        '409' => 'Fournisseurs débiteurs (avances versées)',
        '411' => 'Clients',
        '419' => 'Clients créditeurs (avances reçues)',
        '421' => 'Personnel, avances et acomptes',
        '422' => 'Personnel, rémunérations dues',
        '431' => 'Sécurité sociale (IPRES, CSS)',
        '441' => 'État, impôt sur les bénéfices',
        '443' => 'État, TVA facturée',
        '444' => 'État, TVA due ou crédit de TVA',
        '445' => 'État, TVA récupérable',
        '447' => 'État, impôts retenus à la source',
        '471' => 'Débiteurs et créditeurs divers',
        '521' => 'Banques locales',
        '552' => 'Monnaie électronique (mobile money)',
        '571' => 'Caisse',
        '585' => 'Virements de fonds',
        '601' => 'Achats de marchandises',
        '603' => 'Variations des stocks de biens achetés',
        '604' => 'Achats stockés de matières et fournitures',
        '605' => 'Autres achats (eau, électricité, fournitures)',
        '608' => 'Achats d\'emballages',
        '611' => 'Transports sur achats',
        '618' => 'Autres frais de transport',
        '622' => 'Locations et charges locatives',
        '624' => 'Entretien, réparations et maintenance',
        '625' => 'Primes d\'assurance',
        '627' => 'Publicité et relations publiques',
        '628' => 'Frais de télécommunications',
        '631' => 'Frais bancaires',
        '632' => 'Honoraires',
        '641' => 'Impôts et taxes directs',
        '658' => 'Charges diverses',
        '661' => 'Rémunérations directes versées au personnel',
        '663' => 'Indemnités forfaitaires versées au personnel',
        '664' => 'Charges sociales',
        '671' => 'Intérêts des emprunts',
        '681' => 'Dotations aux amortissements',
        '701' => 'Ventes de marchandises',
        '702' => 'Ventes de produits finis',
        '706' => 'Services vendus',
        '707' => 'Produits accessoires',
        '758' => 'Produits divers',
        '771' => 'Intérêts de prêts',
    ];

    /** Compte des catégories de recettes / dépenses créées par défaut. */
    public const CATEGORY_ACCOUNTS = [
        'Apport en capital' => '101',
        'Remboursement reçu' => '471',
        'Recette diverse' => '758',
        'Loyer' => '622',
        'Électricité et eau' => '605',
        'Téléphone et internet' => '628',
        'Transport et carburant' => '618',
        'Fournitures de bureau' => '605',
        'Salaires et avances' => '421',
        'Impôts et taxes' => '641',
        'Frais bancaires' => '631',
        'Entretien et réparations' => '624',
        'Dépense diverse' => '658',
    ];

    /** Classe (1 à 9) d'un numéro de compte. */
    public static function accountClass(string $code): int
    {
        return (int) substr($code, 0, 1);
    }

    public static function classLabel(int $class): string
    {
        return match ($class) {
            1 => 'Classe 1 — Ressources durables',
            2 => 'Classe 2 — Actif immobilisé',
            3 => 'Classe 3 — Stocks',
            4 => 'Classe 4 — Tiers',
            5 => 'Classe 5 — Trésorerie',
            6 => 'Classe 6 — Charges',
            7 => 'Classe 7 — Produits',
            8 => 'Classe 8 — Autres charges et produits',
            default => 'Classe 9 — Comptabilité analytique',
        };
    }
}
