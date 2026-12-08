<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Règles d'architecture vérifiées automatiquement, pour que les phases suivantes les respectent.
 */
class ArchitectureTest extends TestCase
{
    private function phpFiles(string $dir): array
    {
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2).'/'.$dir));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    public function test_controllers_do_not_open_database_transactions(): void
    {
        foreach ($this->phpFiles('app/Http/Controllers') as $file) {
            $this->assertStringNotContainsString('DB::transaction', file_get_contents($file), basename($file).' : la logique transactionnelle va dans une Action ou un Service.');
        }
    }

    public function test_controllers_do_not_validate_inline(): void
    {
        foreach ($this->phpFiles('app/Http/Controllers') as $file) {
            $this->assertStringNotContainsString('->validate(', file_get_contents($file), basename($file).' : utiliser une FormRequest.');
        }
    }

    public function test_permissions_are_never_checked_with_raw_strings_in_controllers(): void
    {
        foreach ($this->phpFiles('app/Http/Controllers') as $file) {
            $this->assertDoesNotMatchRegularExpression("/Gate::authorize\\('[a-z]+\\.[a-z]+'\\)/", file_get_contents($file), basename($file).' : passer par une Policy.');
        }
    }

    public function test_every_company_model_has_a_policy(): void
    {
        $root = dirname(__DIR__, 2);
        foreach ($this->phpFiles('app/Models') as $file) {
            $source = file_get_contents($file);
            if (str_contains($source, 'use BelongsToCompany') || str_contains($source, 'use BelongsToCompany,')) {
                $model = basename($file, '.php');
                if (in_array($model, ['StockLevel'], true)) {
                    continue; // lu uniquement via Product/Warehouse
                }
                $this->assertFileExists("{$root}/app/Policies/{$model}Policy.php", "Le modèle {$model} doit avoir une Policy.");
            }
        }
    }

    public function test_company_scoped_models_use_the_trait(): void
    {
        $root = dirname(__DIR__, 2);
        foreach (glob("{$root}/database/migrations/*.php") as $migration) {
            preg_match_all("/Schema::create\\('([a-z_]+)'.*?\\}\\);/s", file_get_contents($migration), $tables, PREG_SET_ORDER);
            foreach ($tables as [$block, $table]) {
                if (! str_contains($block, "foreignId('company_id')") || in_array($table, ['company_user', 'document_sequences'], true)) {
                    continue;
                }
                $found = false;
                foreach ($this->phpFiles('app/Models') as $file) {
                    $src = file_get_contents($file);
                    $guess = str_replace('_', '', ucwords(rtrim(preg_replace('/ies$/', 'y', $table), 's'), '_'));
                    if (basename($file, '.php') === $guess && str_contains($src, 'BelongsToCompany')) {
                        $found = true;
                    }
                }
                $this->assertTrue($found, "La table {$table} a un company_id : son modèle doit utiliser BelongsToCompany.");
            }
        }
    }
}
