<?php

namespace App\Services;

use App\Models\BackupLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class BackupService
{
    /**
     * Get backup directory path.
     */
    public static function getBackupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * Create a full, consistent local backup (SQLite VACUUM INTO + documents).
     */
    public static function createBackup(string $type = 'manual'): BackupLog
    {
        $backupDir = self::getBackupDirectory();
        $timestamp = date('Y-m-d_H-i-s');
        $zipFileName = "kafeel_backup_{$timestamp}.zip";
        $zipPath = $backupDir . DIRECTORY_SEPARATOR . $zipFileName;

        $tempSqlitePath = storage_path('app/temp/backup_' . uniqid() . '.sqlite');
        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        try {
            // 1. Safe, consistent SQLite snapshot using VACUUM INTO
            $safeTempPath = str_replace('\\', '/', $tempSqlitePath);
            DB::statement("VACUUM INTO '{$safeTempPath}'");

            // 2. Create Zip Archive
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException("تعذر إنشاء أرشيف النسخ الاحتياطي المضغوط.");
            }

            // Add SQLite database to archive
            $zip->addFile($tempSqlitePath, 'database.sqlite');

            // Add documents directory if exists
            $docsDir = storage_path('app/documents');
            if (file_exists($docsDir)) {
                $files = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($docsDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($files as $name => $file) {
                    if (! $file->isDir()) {
                        $filePath = $file->getRealPath();
                        $relativePath = 'documents/' . substr($filePath, strlen($docsDir) + 1);
                        $zip->addFile($filePath, $relativePath);
                    }
                }
            }

            $zip->close();

            // Cleanup temp SQLite snapshot
            @unlink($tempSqlitePath);

            $fileSize = file_exists($zipPath) ? filesize($zipPath) : 0;

            // Log successful backup
            return BackupLog::create([
                'user_id' => Auth::id(),
                'file_name' => $zipFileName,
                'file_path' => $zipPath,
                'file_size' => $fileSize,
                'backup_type' => $type,
                'status' => 'success',
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            @unlink($tempSqlitePath);
            if (file_exists($zipPath)) {
                @unlink($zipPath);
            }

            return BackupLog::create([
                'user_id' => Auth::id(),
                'file_name' => $zipFileName,
                'file_path' => $zipPath,
                'file_size' => 0,
                'backup_type' => $type,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Restore application state from a verified backup zip file.
     */
    public static function restoreBackup(string $zipPath): array
    {
        if (! file_exists($zipPath)) {
            return ['success' => false, 'message' => 'ملف النسخة الاحتياطية غير موجود.'];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['success' => false, 'message' => 'تعذر فتح ملف النسخة الاحتياطية (الملف تالف).'];
        }

        // Verify that database.sqlite exists inside the zip
        if ($zip->locateName('database.sqlite') === false) {
            $zip->close();
            return ['success' => false, 'message' => 'الأرشيف لا يحتوي على قاعدة بيانات صالحة (database.sqlite).'];
        }

        // 1. Take safety snapshot of current database before restoring
        $safetyDir = storage_path('app/backups/safety_before_restore');
        if (! file_exists($safetyDir)) {
            mkdir($safetyDir, 0755, true);
        }
        $safetyFile = $safetyDir . DIRECTORY_SEPARATOR . 'safety_' . date('Y-m-d_H-i-s') . '.sqlite';
        try {
            $safeSafetyPath = str_replace('\\', '/', $safetyFile);
            DB::statement("VACUUM INTO '{$safeSafetyPath}'");
        } catch (\Throwable $e) {
            // continue
        }

        // 2. Disconnect database connections
        DB::disconnect();

        // 3. Extract database to temp and replace
        $tempExtractDir = storage_path('app/temp/restore_' . uniqid());
        mkdir($tempExtractDir, 0755, true);
        $zip->extractTo($tempExtractDir);
        $zip->close();

        $restoredDbPath = $tempExtractDir . DIRECTORY_SEPARATOR . 'database.sqlite';
        $currentDbPath = database_path('database.sqlite');

        if (file_exists($restoredDbPath)) {
            copy($restoredDbPath, $currentDbPath);
        }

        // 4. Restore documents if present
        $restoredDocs = $tempExtractDir . DIRECTORY_SEPARATOR . 'documents';
        if (file_exists($restoredDocs)) {
            $targetDocs = storage_path('app/documents');
            if (! file_exists($targetDocs)) {
                mkdir($targetDocs, 0755, true);
            }
            // copy files
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($restoredDocs, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $file) {
                if (! $file->isDir()) {
                    $src = $file->getRealPath();
                    $rel = substr($src, strlen($restoredDocs) + 1);
                    $dst = $targetDocs . DIRECTORY_SEPARATOR . $rel;
                    $dstDir = dirname($dst);
                    if (! file_exists($dstDir)) {
                        mkdir($dstDir, 0755, true);
                    }
                    copy($src, $dst);
                }
            }
        }

        // Reconnect DB
        DB::reconnect();

        return [
            'success' => true,
            'message' => 'تم استرجاع النسخة الاحتياطية بنجاح.',
            'safety_snapshot' => $safetyFile,
        ];
    }
}
