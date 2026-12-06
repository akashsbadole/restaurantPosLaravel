<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    private const DIRECTORY = 'backups';

    public function index(): View
    {
        $files = $this->backupFiles();

        return view('admin.backups.index', [
            'backups' => $files,
        ]);
    }

    public function create(): RedirectResponse
    {
        $exit = Artisan::call('db:backup', ['--path' => self::DIRECTORY]);

        if ($exit !== 0) {
            return back()->with('error', __('Backup failed. Check the application log.'));
        }

        return back()->with('status', __('A new backup has been created.'));
    }

    public function download(string $filename): BinaryFileResponse
    {
        abort_unless($this->isSafeName($filename), 404);

        $path = $this->directory().DIRECTORY_SEPARATOR.$filename;
        abort_unless(is_file($path), 404);

        return response()->download($path);
    }

    /**
     * @return array<int, array{name: string, size: int, date: string}>
     */
    private function backupFiles(): array
    {
        $dir = $this->directory();
        if (! is_dir($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'date' => date('Y-m-d H:i', $file->getMTime()),
            ])
            ->sortByDesc('date')
            ->values()
            ->all();
    }

    private function directory(): string
    {
        return storage_path('app/'.self::DIRECTORY);
    }

    private function isSafeName(string $filename): bool
    {
        return $filename !== '' && basename($filename) === $filename && ! str_contains($filename, '..');
    }
}
