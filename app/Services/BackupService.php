<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class BackupService
{
    protected string $disk = 'backups';
    protected string $directory = 'database';

    public function createBackup(): array
    {
        $filename = 'backup_' . now()->format('Y-m-d_H-i-s') . '.sql';
        $path = $this->directory . '/' . $filename;

        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '3306';
        $database = $config['database'];
        $username = $config['username'];

        Storage::disk($this->disk)->makeDirectory($this->directory);

        $command = sprintf(
            'mysqldump -h %s -P %s -u %s %s > %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database),
            escapeshellarg(storage_path("app/{$path}"))
        );

        exec($command . ' 2>&1', $output, $returnCode);

        if ($returnCode !== 0) {
            throw new \Exception('Backup failed: ' . implode("\n", $output));
        }

        $fullPath = Storage::disk($this->disk)->path($path);

        return [
            'filename' => $filename,
            'path' => $path,
            'size' => Storage::disk($this->disk)->size($path),
            'created_at' => now()->toDateTimeString(),
        ];
    }

    public function restoreBackup(string $filename): bool
    {
        $path = $this->directory . '/' . $filename;

        if (! Storage::disk($this->disk)->exists($path)) {
            throw new \Exception("Backup file not found: {$filename}");
        }

        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '3306';
        $database = $config['database'];
        $username = $config['username'];

        $fullPath = Storage::disk($this->disk)->path($path);

        $command = sprintf(
            'mysql -h %s -P %s -u %s %s < %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database),
            escapeshellarg($fullPath)
        );

        exec($command . ' 2>&1', $output, $returnCode);

        if ($returnCode !== 0) {
            throw new \Exception('Restore failed: ' . implode("\n", $output));
        }

        return true;
    }

    public function listBackups(): array
    {
        $files = Storage::disk($this->disk)->files($this->directory);

        return array_map(function ($file) {
            return [
                'filename' => basename($file),
                'path' => $file,
                'size' => Storage::disk($this->disk)->size($file),
                'created_at' => date('Y-m-d H:i:s', Storage::disk($this->disk)->lastModified($file)),
            ];
        }, $files);
    }

    public function deleteBackup(string $filename): bool
    {
        $path = $this->directory . '/' . $filename;

        if (! Storage::disk($this->disk)->exists($path)) {
            throw new \Exception("Backup file not found: {$filename}");
        }

        return Storage::disk($this->disk)->delete($path);
    }
}
