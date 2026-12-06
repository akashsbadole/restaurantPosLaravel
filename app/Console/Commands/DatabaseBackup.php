<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class DatabaseBackup extends Command
{
    protected $signature = 'db:backup {--path= : Custom output directory relative to storage/app}';

    protected $description = 'Create a timestamped backup of the application database (supports sqlite and mysql).';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.$connection");

        $baseDir = $this->option('path') ?: 'backups';
        $dir = storage_path('app/'.$baseDir);
        File::ensureDirectoryExists($dir);

        $filename = 'backup-'.now()->format('Ymd-His').'.'.$this->extension($connection);
        $target = $dir.DIRECTORY_SEPARATOR.$filename;

        try {
            $connection === 'sqlite' ? $this->backupSqlite($config, $target) : $this->backupMysql($config, $target);
        } catch (\Throwable $e) {
            Log::error('Database backup failed', ['error' => $e->getMessage()]);
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }

        Log::info('Database backup created', ['path' => $target]);
        $this->info('Backup created: '.$target);

        return self::SUCCESS;
    }

    private function extension(string $connection): string
    {
        return $connection === 'sqlite' ? 'sqlite' : 'sql';
    }

    private function backupSqlite(array $config, string $target): void
    {
        $source = $config['database'] ?? database_path('database.sqlite');

        if ($source === ':memory:') {
            file_put_contents($target, '');

            return;
        }

        if (! is_file($source)) {
            throw new \RuntimeException('SQLite database file not found at '.$source);
        }
        if (! copy($source, $target)) {
            throw new \RuntimeException('Failed to copy SQLite database file.');
        }
    }

    private function backupMysql(array $config, string $target): void
    {
        $process = new Process([
            'mysqldump',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--password='.$config['password'],
            '--single-transaction',
            '--quick',
            $config['database'],
        ]);
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException($process->getErrorOutput() ?: 'mysqldump failed.');
        }

        if (file_put_contents($target, $process->getOutput()) === false) {
            throw new \RuntimeException('Failed to write backup file.');
        }
    }
}
