<?php

namespace App\Services;

use App\Enums\LoginChannel;
use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logique d'authentification commune au web et à l'API :
 * limitation des tentatives, vérification du statut, journalisation.
 */
class AuthService
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    /**
     * Vérifie les identifiants et renvoie l'utilisateur.
     *
     * @throws ValidationException
     */
    public function validateCredentials(string $email, string $password, string $ip, ?string $userAgent, LoginChannel $channel): User
    {
        $email = Str::lower(trim($email));
        $key = $this->throttleKey($email, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            event(new Lockout(request()));
            $this->log(null, $email, $channel, false, 'throttled', $ip, $userAgent);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($key),
                    'minutes' => ceil(RateLimiter::availableIn($key) / 60),
                ]),
            ]);
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $this->log($user, $email, $channel, false, 'invalid_credentials', $ip, $userAgent);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->isActive()) {
            $this->log($user, $email, $channel, false, 'suspended', $ip, $userAgent);

            throw ValidationException::withMessages(['email' => __('auth.suspended')]);
        }

        RateLimiter::clear($key);

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        return $user;
    }

    /**
     * Enregistre une connexion réussie.
     */
    public function recordSuccessfulLogin(User $user, string $ip, ?string $userAgent, LoginChannel $channel): void
    {
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->saveQuietly();

        $this->log($user, $user->email, $channel, true, null, $ip, $userAgent);
    }

    public function throttleKey(string $email, string $ip): string
    {
        return 'login:'.Str::transliterate(Str::lower($email)).'|'.$ip;
    }

    private function log(?User $user, string $email, LoginChannel $channel, bool $successful, ?string $reason, string $ip, ?string $userAgent): void
    {
        LoginActivity::create([
            'user_id' => $user?->id,
            'email' => $email,
            'channel' => $channel,
            'successful' => $successful,
            'reason' => $reason,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 490, '') : null,
        ]);
    }
}
