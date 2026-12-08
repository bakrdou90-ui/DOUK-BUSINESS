<?php

return [
    /*
    | Paramètres propres à DOUK BUSINESS.
    */
    'name' => env('APP_NAME', 'DOUK BUSINESS'),

    'locales' => ['fr', 'en'],

    // Durée de validité des jetons API (applications mobiles), en jours.
    'api_token_days' => (int) env('API_TOKEN_DAYS', 30),

    // Compte super administrateur créé par le seeder (uniquement s'il n'existe pas).
    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Administrateur'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],
];
