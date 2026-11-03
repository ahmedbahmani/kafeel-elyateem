<?php

namespace App\Filament\Pages;

use App\Models\BackupLog;
use App\Models\Setting;
use App\Services\BackupService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Actions\Action;

class BackupPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationLabel = 'النسخ الاحتياطي والاسترجاع';

    protected static ?string $title = 'إدارة النسخ الاحتياطي واسترجاع البيانات';

    protected static ?string $navigationGroup = 'الأمان والنسخ الاحتياطي';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('backups', 'security');
    }

    protected static string $view = 'filament.pages.backup-page';

    public function getBackups()
    {
        return BackupLog::orderByDesc('created_at')->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_backup')
                ->label('إنشاء نسخة احتياطية فورية الآن')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->action(function () {
                    $log = BackupService::createBackup('manual');

                    if ($log->status === 'success') {
                        Notification::make()
                            ->title('تم إنشاء النسخة الاحتياطية بنجاح')
                            ->body("اسم الأرشيف: {$log->file_name} (الحجم: {$log->formatted_size})")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('فشل إنشاء النسخة الاحتياطية')
                            ->body($log->error_message)
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function downloadBackup(int $id)
    {
        $log = BackupLog::findOrFail($id);

        if (file_exists($log->file_path)) {
            return response()->download($log->file_path, $log->file_name);
        }

        Notification::make()
            ->title('ملف الأرشيف غير موجود على القرص')
            ->danger()
            ->send();
    }

    public function restoreBackup(int $id)
    {
        $log = BackupLog::findOrFail($id);
        $result = BackupService::restoreBackup($log->file_path);

        if ($result['success']) {
            Notification::make()
                ->title('تم استرجاع قاعدة البيانات والملفات بنجاح')
                ->body('تم أخذ نسخة أمان احتياطية قبل الاستبدال.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('فشل استرجاع النسخة')
                ->body($result['message'])
                ->danger()
                ->send();
        }
    }
}
