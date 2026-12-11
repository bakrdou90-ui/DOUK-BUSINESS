<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Number;
use Throwable;

/**
 * Sauvegarde la base de données (planifiée chaque nuit, voir routes/console.php) et supprime les plus anciennes.
 */
class BackupDatabase extends Command
{
    protected $signature = 'douk:backup {--keep= : nombre de sauvegardes à conserver (par défaut BACKUP_KEEP, 14)}';

    protected $description = 'Sauvegarde la base de données dans storage/app/backups (fichier .sql.gz)';

    public function handle(DatabaseBackup $backup): int
    {
        try {
            $path = $backup->create();
        } catch (Throwable $e) {
            report($e);
            $this->error('Échec de la sauvegarde : '.$e->getMessage());

            return self::FAILURE;
        }

        $removed = $backup->prune((int) ($this->option('keep') ?: config('douk.backup.keep', 14)));
        $this->info(sprintf('Sauvegarde créée : %s (%s).', $path, Number::fileSize(filesize($path))));
        if ($removed) {
            $this->line("{$removed} ancienne(s) sauvegarde(s) supprimée(s).");
        }

        return self::SUCCESS;
    }
}
