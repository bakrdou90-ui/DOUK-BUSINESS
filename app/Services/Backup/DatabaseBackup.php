<?php

namespace App\Services\Backup;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Sauvegarde de la base de données en SQL compressé (.sql.gz), sans dépendre de mysqldump :
 * fonctionne sur un hébergement mutualisé, sous Windows (Herd) comme sous Linux.
 * - MySQL / MariaDB : structure (SHOW CREATE TABLE) + données, restaurable avec `mysql < fichier.sql`
 *   ou l'import de phpMyAdmin ;
 * - SQLite : structure (sqlite_master) + données, restaurable avec `sqlite3 base.sqlite < fichier.sql`.
 * Les fichiers sont écrits dans storage/app/backups (hors du dossier public) ; les plus anciens sont supprimés
 * au-delà du nombre à conserver.
 */
class DatabaseBackup
{
    private const CHUNK = 500;

    public function directory(): string
    {
        $dir = config('douk.backup.path') ?: storage_path('app/backups');
        File::ensureDirectoryExists($dir, 0750);

        return $dir;
    }

    /** Crée une sauvegarde et renvoie le chemin du fichier. */
    public function create(): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException("Sauvegarde non prise en charge pour le pilote {$driver}.");
        }

        $name = 'douk-'.now()->format('Y-m-d-His').'.sql.gz';
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;
        $tmp = $path.'.part';
        $gz = gzopen($tmp, 'wb6');
        if (! $gz) {
            throw new RuntimeException("Impossible d'écrire dans {$tmp}.");
        }

        try {
            $write = fn (string $sql) => gzwrite($gz, $sql);
            $write('-- DOUK BUSINESS : sauvegarde du '.now()->format('d/m/Y H:i:s')." ({$driver})\n");
            $write($driver === 'sqlite' ? "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n" : "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");

            foreach ($this->tables($driver) as $table) {
                $write("\n-- Table {$table}\n");
                $write($this->dropStatement($driver, $table));
                $write($this->createStatement($driver, $table).";\n");
                $this->dumpRows($table, $driver, $write);
            }

            $write($driver === 'sqlite' ? "COMMIT;\nPRAGMA foreign_keys=ON;\n" : "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            gzclose($gz);
        }

        if (! rename($tmp, $path)) {
            throw new RuntimeException("Impossible de finaliser la sauvegarde {$path}.");
        }

        return $path;
    }

    /**
     * @return Collection<int, array{name: string, size: int, created_at: Carbon}>
     */
    public function list(): Collection
    {
        return collect(File::files($this->directory()))
            ->filter(fn ($file) => preg_match('/^douk-[0-9-]+\.sql\.gz$/', $file->getFilename()))
            ->map(fn ($file) => ['name' => $file->getFilename(), 'size' => $file->getSize(), 'created_at' => Carbon::createFromTimestamp($file->getMTime())])
            ->sortByDesc('name')->values();
    }

    /** Supprime les sauvegardes au-delà des $keep plus récentes ; renvoie le nombre de fichiers supprimés. */
    public function prune(int $keep): int
    {
        $old = $this->list()->slice(max(1, $keep));
        foreach ($old as $backup) {
            File::delete($this->path($backup['name']));
        }

        return $old->count();
    }

    /** Chemin d'une sauvegarde à partir de son nom (refuse tout autre fichier). */
    public function path(string $name): string
    {
        if (! preg_match('/^douk-[0-9-]+\.sql\.gz$/', $name)) {
            throw new RuntimeException('Nom de sauvegarde invalide.');
        }

        return $this->directory().DIRECTORY_SEPARATOR.$name;
    }

    /** @return list<string> */
    private function tables(string $driver): array
    {
        if ($driver === 'sqlite') {
            return DB::table('sqlite_master')->where('type', 'table')->where('name', 'not like', 'sqlite_%')->orderBy('name')->pluck('name')->all();
        }

        return collect(DB::select('SHOW FULL TABLES WHERE Table_type = ?', ['BASE TABLE']))
            ->map(fn ($row) => array_values((array) $row)[0])->sort()->values()->all();
    }

    private function dropStatement(string $driver, string $table): string
    {
        return 'DROP TABLE IF EXISTS '.$this->quote($driver, $table).";\n";
    }

    private function createStatement(string $driver, string $table): string
    {
        if ($driver === 'sqlite') {
            return (string) DB::table('sqlite_master')->where('type', 'table')->where('name', $table)->value('sql');
        }
        $row = (array) DB::selectOne('SHOW CREATE TABLE '.$this->quote($driver, $table));

        return (string) array_values($row)[1];
    }

    private function dumpRows(string $table, string $driver, callable $write): void
    {
        $pdo = DB::connection()->getPdo();
        $quoted = $this->quote($driver, $table);
        $offset = 0;
        do {
            $rows = DB::table($table)->offset($offset)->limit(self::CHUNK)->orderByRaw('1')->get();
            if ($rows->isEmpty()) {
                break;
            }
            $columns = implode(', ', array_map(fn ($c) => $this->quote($driver, $c), array_keys((array) $rows->first())));
            $values = $rows->map(fn ($row) => '('.implode(', ', array_map(fn ($v) => match (true) {
                $v === null => 'NULL',
                is_bool($v) => $v ? '1' : '0',
                is_int($v), is_float($v) => (string) $v,
                default => $pdo->quote((string) $v),
            }, (array) $row)).')')->implode(",\n");
            $write("INSERT INTO {$quoted} ({$columns}) VALUES\n{$values};\n");
            $offset += self::CHUNK;
        } while ($rows->count() === self::CHUNK);
    }

    private function quote(string $driver, string $identifier): string
    {
        return $driver === 'sqlite' ? '"'.str_replace('"', '""', $identifier).'"' : '`'.str_replace('`', '``', $identifier).'`';
    }
}
