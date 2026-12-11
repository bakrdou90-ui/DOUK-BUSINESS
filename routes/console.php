<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tâches planifiées. En production, une seule ligne cron suffit (voir docs/DEPLOIEMENT.md) :
| * * * * * cd /chemin/vers/douk-business && php artisan schedule:run >> /dev/null 2>&1
*/

// Sauvegarde quotidienne de la base, avec rotation (BACKUP_KEEP)
Schedule::command('douk:backup')->dailyAt(config('douk.backup.time', '02:15'))->withoutOverlapping()->onOneServer();

// Nettoyage des jetons API expirés et des données temporaires
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('auth:clear-resets')->everyFifteenMinutes();
