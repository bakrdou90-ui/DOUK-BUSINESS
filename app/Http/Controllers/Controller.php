<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /** Nombre de lignes par page choisi par l'utilisateur (20, 50 ou 100). */
    protected function perPage(Request $request, int $default = 20): int
    {
        $value = $request->integer('per_page', $default);

        return in_array($value, [20, 50, 100], true) ? $value : $default;
    }
}
