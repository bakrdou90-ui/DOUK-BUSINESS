<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Contrôle de mise en production : configuration, sécurité, base, droits d'écriture, sauvegardes.
 * Code de sortie 1 si un point bloquant est détecté (utilisable dans un script de déploiement).
 */
class CheckInstallation extends Command
{
    protected $signature = 'douk:check';

    protected $description = 'Vérifie la configuration de production (sécurité, base, dossiers, sauvegardes)';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    private bool $blocking = false;

    public function handle(DatabaseBackup $backups): int
    {
        $production = app()->environment('production');

        $this->check('Clé d\'application (APP_KEY)', filled(config('app.key')), 'Lancez php artisan key:generate.');
        $this->check('Mode débogage désactivé (APP_DEBUG=false)', ! config('app.debug'), 'Ne jamais laisser APP_DEBUG=true en production : il affiche les secrets.', $production);
        $this->check('Environnement production (APP_ENV)', $production, 'Mettez APP_ENV=production sur le serveur.', false);
        $this->check('Adresse en HTTPS (APP_URL)', str_starts_with((string) config('app.url'), 'https://'), 'Installez un certificat (Let\'s Encrypt) et utilisez https://.', $production);
        $this->check('Cookies de session sécurisés (SESSION_SECURE_COOKIE)', (bool) config('session.secure'), 'Mettez SESSION_SECURE_COOKIE=true (avec HTTPS).', $production);
        $this->check('Sessions chiffrées (SESSION_ENCRYPT)', (bool) config('session.encrypt'), 'Mettez SESSION_ENCRYPT=true.', false);
        $this->check('Envoi des e-mails configuré (MAIL_MAILER)', config('mail.default') !== 'log', 'Configurez MAIL_* pour les e-mails de réinitialisation de mot de passe.', false);

        try {
            DB::connection()->getPdo();
            $pending = collect(app('migrator')->getMigrationFiles(database_path('migrations')))->keys()
                ->diff(DB::table('migrations')->pluck('migration'))->count();
            $this->check('Connexion à la base de données', true, '');
            $this->check('Migrations à jour', $pending === 0, "{$pending} migration(s) en attente : php artisan migrate --force.");
        } catch (Throwable $e) {
            $this->check('Connexion à la base de données', false, $e->getMessage());
        }

        foreach ([storage_path(), storage_path('logs'), storage_path('framework/sessions'), base_path('bootstrap/cache')] as $dir) {
            $this->check('Dossier accessible en écriture : '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir), File::isWritable($dir), 'Donnez les droits d\'écriture à l\'utilisateur du serveur web.');
        }

        $last = $backups->list()->first();
        $this->check('Sauvegarde de moins de 48 h', $last && $last['created_at']->gt(now()->subHours(48)),
            'Aucune sauvegarde récente : vérifiez la tâche cron (php artisan schedule:run) ou lancez php artisan douk:backup.', false);
        $this->check('Sauvegardes hors du dossier public', ! str_starts_with(realpath($backups->directory()) ?: '', realpath(public_path()) ?: '-'), 'BACKUP_PATH ne doit pas pointer dans public/.');

        $this->table(['État', 'Contrôle', 'Action'], $this->rows);
        $this->blocking ? $this->error('Des points bloquants doivent être corrigés.') : $this->info('Installation conforme.');

        return $this->blocking ? self::FAILURE : self::SUCCESS;
    }

    private function check(string $label, bool $ok, string $fix, bool $blocking = true): void
    {
        $this->rows[] = [$ok ? 'OK' : ($blocking ? 'ERREUR' : 'Attention'), $label, $ok ? '' : $fix];
        $this->blocking = $this->blocking || (! $ok && $blocking);
    }
}
