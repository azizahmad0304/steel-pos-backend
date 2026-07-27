<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;

class BackupController extends Controller
{
    public function backup(Request $request): JsonResponse
    {
        $backupPath = storage_path('app/backups');

        if (!File::exists($backupPath)) {
            File::makeDirectory($backupPath, 0755, true);
        }

        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $filePath = $backupPath . '/' . $filename;

        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');
        $host = config('database.connections.mysql.host');
        $port = config('database.connections.mysql.port');

        try {
            $command = sprintf(
                '%s --host=%s --port=%s --user=%s --password=%s --single-transaction --routines --triggers %s > "%s" 2>&1',
                escapeshellarg($this->findMysqlBin('mysqldump')),
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username),
                escapeshellarg($password),
                escapeshellarg($database),
                $filePath
            );

            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                throw ValidationException::withMessages([
                    'backup' => ['Backup failed: ' . implode("\n", $output)],
                ]);
            }

            $fileSize = File::size($filePath);

            return response()->json([
                'success' => true,
                'message' => 'Backup created successfully.',
                'data' => [
                    'filename' => $filename,
                    'size' => $this->formatBytes($fileSize),
                    'size_bytes' => $fileSize,
                    'created_at' => now()->format('Y-m-d H:i:s'),
                    'path' => 'storage/backups/' . $filename,
                ],
            ]);
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'backup' => ['Backup failed: ' . $e->getMessage()],
            ]);
        }
    }

    public function restore(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|sql,mimes:application/sql,text/plain',
        ]);

        $backupPath = storage_path('app/backups');

        if (!File::exists($backupPath)) {
            File::makeDirectory($backupPath, 0755, true);
        }

        $filename = 'restore_' . date('Y-m-d_H-i-s') . '.sql';
        $filePath = $backupPath . '/' . $filename;

        try {
            $request->file('file')->move($backupPath, $filename);

            $database = config('database.connections.mysql.database');
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');
            $host = config('database.connections.mysql.host');
            $port = config('database.connections.mysql.port');

            $command = sprintf(
                '%s --host=%s --port=%s --user=%s --password=%s %s < "%s" 2>&1',
                escapeshellarg($this->findMysqlBin('mysql')),
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username),
                escapeshellarg($password),
                escapeshellarg($database),
                $filePath
            );

            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                throw ValidationException::withMessages([
                    'restore' => ['Restore failed: ' . implode("\n", $output)],
                ]);
            }

            File::delete($filePath);

            return response()->json([
                'success' => true,
                'message' => 'Database restored successfully.',
            ]);
        } catch (\Exception $e) {
            File::delete($filePath);
            throw ValidationException::withMessages([
                'restore' => ['Restore failed: ' . $e->getMessage()],
            ]);
        }
    }

    public function listBackups(): JsonResponse
    {
        $backupPath = storage_path('app/backups');

        if (!File::exists($backupPath)) {
            return response()->json([
                'success' => true,
                'data' => ['backups' => []],
            ]);
        }

        $files = File::files($backupPath);
        $backups = collect($files)
            ->filter(function ($file) {
                return $file->getExtension() === 'sql';
            })
            ->map(function ($file) {
                return [
                    'filename' => $file->getFilename(),
                    'size' => $this->formatBytes($file->getSize()),
                    'size_bytes' => $file->getSize(),
                    'created_at' => date('Y-m-d H:i:s', $file->getCTime()),
                    'modified_at' => date('Y-m-d H:i:s', $file->getMTime()),
                ];
            })
            ->sortByDesc('created_at')
            ->values();

        return response()->json([
            'success' => true,
            'data' => ['backups' => $backups],
        ]);
    }

    public function delete(Request $request, string $filename): JsonResponse
    {
        $backupPath = storage_path('app/backups');
        $filePath = $backupPath . '/' . basename($filename);

        if (!File::exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'Backup file not found.',
            ], 404);
        }

        File::delete($filePath);

        return response()->json([
            'success' => true,
            'message' => 'Backup deleted successfully.',
        ]);
    }

    private function findMysqlBin(string $binary): string
    {
        $paths = [
            'C:\\xampp\\mysql\\bin\\' . $binary . '.exe',
            '/usr/bin/' . $binary,
            '/usr/local/bin/' . $binary,
        ];

        foreach ($paths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return $binary;
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
