<?php

namespace Tests\Feature;

use App\Models\BackupLog;
use App\Models\User;
use App\Services\BackupService;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    /**
     * Test full backup creation: produces valid zip containing database.sqlite.
     */
    public function test_backup_creation_and_zip_integrity(): void
    {
        $backupLog = BackupService::createBackup('manual');

        $this->assertEquals('success', $backupLog->status, "Backup failed with error: {$backupLog->error_message}");
        $this->assertFileExists($backupLog->file_path);
        $this->assertGreaterThan(0, $backupLog->file_size);

        // Verify ZIP contents
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($backupLog->file_path));
        $this->assertNotFalse($zip->locateName('database.sqlite'), 'database.sqlite must be present in backup zip');
        $zip->close();
    }

    /**
     * Test Filament backup page access.
     */
    public function test_backup_page_accessible_by_admin(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@kafil-elyateem.dz'],
            [
                'name' => 'مدير تجريبي',
                'password' => bcrypt('password'),
            ]
        );

        $response = $this->actingAs($admin)->get('/admin/backup-page');
        $response->assertStatus(200);
        $response->assertSee('النسخ الاحتياطي');
    }
}
