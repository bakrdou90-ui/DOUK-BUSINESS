<?php

return [
    /*
    | Paramètres propres à DOUK BUSINESS.
    */
    'name' => env('APP_NAME', 'DOUK BUSINESS'),

    // Langues de l'interface (le français est la seule traduction complète pour l'instant).
    'locales' => ['fr'],

    // Fuseau horaire par défaut des entreprises (les dates sont stockées en UTC et affichées dans ce fuseau).
    'default_timezone' => env('DEFAULT_TIMEZONE', 'Africa/Dakar'),
    'timezones' => [
        'Africa/Dakar' => 'Dakar, Bamako, Conakry, Ouagadougou (GMT)',
        'Africa/Abidjan' => 'Abidjan, Lomé, Accra (GMT)',
        'Africa/Lagos' => 'Lagos, Douala, Kinshasa, Niamey, Cotonou (GMT+1)',
        'Africa/Casablanca' => 'Casablanca, Rabat (Maroc)',
        'Africa/Algiers' => 'Alger, Tunis (GMT+1)',
        'Africa/Lubumbashi' => 'Lubumbashi, Bujumbura, Kigali (GMT+2)',
        'Indian/Antananarivo' => 'Antananarivo, Comores (GMT+3)',
        'Indian/Mauritius' => 'Maurice (GMT+4)',
        'Europe/Paris' => 'Paris, Bruxelles, Genève',
        'America/Montreal' => 'Montréal, Québec',
        'America/Port-au-Prince' => 'Port-au-Prince (Haïti)',
        'UTC' => 'UTC',
    ],

    // Devise par défaut des nouvelles entreprises et devises proposées.
    'default_currency' => env('DEFAULT_CURRENCY', 'XOF'),
    'currencies' => [
        'XOF' => 'Franc CFA (BCEAO)',
        'XAF' => 'Franc CFA (BEAC)',
        'EUR' => 'Euro',
        'USD' => 'Dollar américain',
        'MAD' => 'Dirham marocain',
        'GNF' => 'Franc guinéen',
        'CDF' => 'Franc congolais',
        'GBP' => 'Livre sterling',
        'CAD' => 'Dollar canadien',
        'CHF' => 'Franc suisse',
        'CNY' => 'Yuan chinois',
        'NGN' => 'Naira nigérian',
        'GHS' => 'Cedi ghanéen',
        'DZD' => 'Dinar algérien',
        'TND' => 'Dinar tunisien',
    ],

    // Autorise un stock négatif lors des sorties (déconseillé).
    'allow_negative_stock' => (bool) env('ALLOW_NEGATIVE_STOCK', false),

    // Durée de validité des jetons API (applications mobiles), en jours.
    'api_token_days' => (int) env('API_TOKEN_DAYS', 30),

    // Compte super administrateur créé par le seeder (uniquement s'il n'existe pas).
    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Administrateur'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    // Sauvegardes de la base (commande douk:backup, planifiée chaque nuit).
    'backup' => [
        'path' => env('BACKUP_PATH'), // vide = storage/app/backups
        'keep' => (int) env('BACKUP_KEEP', 14), // nombre de sauvegardes conservées
        'time' => env('BACKUP_TIME', '02:15'), // heure de la sauvegarde automatique
    ],
];
