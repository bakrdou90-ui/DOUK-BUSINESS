<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Backup\DatabaseBackup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sauvegardes de la base (super administrateur) : liste, sauvegarde immédiate, téléchargement, suppression.
 */
class BackupController extends Controller
{
    public function __construct(private readonly DatabaseBackup $backups) {}

    public function index(): View
    {
        $this->authorize('manage-backups');

        return view('admin.backups.index', [
            'backups' => $this->backups->list(),
            'keep' => (int) config('douk.backup.keep'),
            'time' => config('douk.backup.time'),
            'directory' => $this->backups->directory(),
            'freeSpace' => @disk_free_space($this->backups->directory()) ?: null,
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->authorize('manage-backups');
        $path = $this->backups->create();
        $this->backups->prune((int) config('douk.backup.keep'));

        return back()->with('status', sprintf('Sauvegarde %s créée (%s).', basename($path), Number::fileSize(filesize($path))));
    }

    public function download(string $name): BinaryFileResponse
    {
        $this->authorize('manage-backups');

        return response()->download($this->file($name), $name, ['Content-Type' => 'application/gzip']);
    }

    public function destroy(string $name): RedirectResponse
    {
        $this->authorize('manage-backups');
        File::delete($this->file($name));

        return back()->with('status', "Sauvegarde {$name} supprimée.");
    }

    private function file(string $name): string
    {
        try {
            $path = $this->backups->path($name);
        } catch (RuntimeException) {
            abort(404);
        }
        abort_unless(is_file($path), 404);

        return $path;
    }
}
