<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Violation d'une règle métier (ex. « impossible de retirer le dernier propriétaire »).
 * Levée par les Actions ; affichée automatiquement :
 * - web : retour au formulaire avec le message (sous le champ concerné si $field est fourni) ;
 * - API : réponse 422 au format standard de validation.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $this->getMessage(),
                'errors' => $this->field ? [$this->field => [$this->getMessage()]] : (object) [],
            ], 422);
        }

        $redirect = back()->withInput();

        return $this->field
            ? $redirect->withErrors([$this->field => $this->getMessage()])
            : $redirect->with('error', $this->getMessage());
    }
}
