<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Sécurité du compte : changement de mot de passe et fermeture des autres sessions.
 */
class SecureAccount
{
    /**
     * Change le mot de passe, ferme les autres sessions web et révoque les jetons mobiles.
     */
    public function changePassword(User $user, string $password, ?string $currentSessionId): void
    {
        $user->forceFill(['password' => $password])->save();
        $this->closeOtherSessions($user, $currentSessionId);
        $user->tokens()->delete();
    }

    /**
     * Ferme toutes les sessions web de l'utilisateur sauf la session en cours.
     *
     * @return int nombre de sessions fermées
     */
    public function closeOtherSessions(User $user, ?string $currentSessionId): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($currentSessionId, fn ($q) => $q->where('id', '!=', $currentSessionId))
            ->delete();
    }
}
