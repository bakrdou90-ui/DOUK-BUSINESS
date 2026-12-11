<?php

namespace Tests\Feature\Platform;

use App\Enums\CompanyRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/backups-'.uniqid());
        config(['douk.backup.path' => $this->dir, 'douk.backup.keep' => 2]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_backup_command_dumps_a_restorable_database_and_rotates(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Customer::factory()->create(['name' => "Boutique l'Étoile"]);

        $this->artisan('douk:backup')->assertSuccessful();
        $files = File::files($this->dir);
        $this->assertCount(1, $files);
        $sql = gzdecode(file_get_contents($files[0]->getPathname()));
        $this->assertMatchesRegularExpression('/CREATE TABLE [`"]customers[`"]/', $sql);
        $this->assertStringContainsString('Boutique l', $sql);

        // Restauration dans une base vierge : mêmes données (SQLite ; MySQL vérifié par CHECKSUM TABLE)
        if (DB::getDriverName() === 'sqlite') {
            $restored = new \PDO('sqlite::memory:');
            $restored->exec($sql);
            $this->assertSame("Boutique l'Étoile", $restored->query('select name from customers')->fetchColumn());
            $this->assertSame($company->name, $restored->query('select name from companies')->fetchColumn());
        }

        // Rotation : 2 conservées
        foreach (['douk-2020-01-01-000000.sql.gz', 'douk-2020-01-02-000000.sql.gz'] as $old) {
            File::put($this->dir.'/'.$old, gzencode('-- ancienne'));
        }
        $this->artisan('douk:backup')->assertSuccessful();
        $this->assertCount(2, File::files($this->dir));
        $this->assertFileDoesNotExist($this->dir.'/douk-2020-01-01-000000.sql.gz');
    }

    public function test_backups_page_is_reserved_to_super_admin(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $this->get('/admin/backups')->assertForbidden();
        $this->post('/admin/backups')->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin);
        $this->get('/admin/backups')->assertOk()->assertSee('Aucune sauvegarde');
        $this->post('/admin/backups')->assertSessionHas('status');
        $name = File::files($this->dir)[0]->getFilename();
        $this->get('/admin/backups')->assertSee($name);
        $this->get("/admin/backups/{$name}")->assertOk()->assertDownload($name);
        $this->get('/admin/backups/..%2F.env')->assertNotFound();
        $this->get('/admin/backups/douk-1999-01-01-000000.sql.gz')->assertNotFound();
        $this->delete("/admin/backups/{$name}")->assertSessionHas('status');
        $this->assertCount(0, File::files($this->dir));
    }
}
