<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;
use Illuminate\Contracts\Support\Htmlable;

class EditProfile extends BaseEditProfile
{
    protected static ?string $navigationLabel = 'الملف الشخصي';

    public static function getLabel(): string
    {
        return 'الملف الشخصي وإعدادات الحساب';
    }

    public function getTitle(): string | Htmlable
    {
        return 'الملف الشخصي وإعدادات الحساب';
    }

    public function getHeading(): string | Htmlable
    {
        return 'الملف الشخصي وإعدادات الحساب';
    }

    public function getSubheading(): ?string
    {
        return 'تعديل الصورة الرمزية، البريد الإلكتروني، وكلمة المرور';
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'تم حفظ وتحديث الملف الشخصي بنجاح';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('الصورة الشخصية والمعلومات الأساسية')
                    ->description('تعديل الصورة الرمزية والبيانات الشخصية لحسابك')
                    ->icon('heroicon-o-user-circle')
                    ->schema([
                        FileUpload::make('avatar_url')
                            ->label('الصورة الشخصية (Avatar)')
                            ->avatar()
                            ->image()
                            ->disk('public')
                            ->directory('avatars')
                            ->visibility('public')
                            ->maxSize(5120) // 5 MB
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->alignCenter()
                            ->helperText('انقر لرفع صورة شخصية لحسابك (JPG, PNG, WEBP)'),

                        $this->getNameFormComponent()
                            ->label('الاسم الكامل للمشرف')
                            ->placeholder('اسم المستخدم أو المشرف')
                            ->required(),

                        $this->getEmailFormComponent()
                            ->label('البريد الإلكتروني لتسجيل الدخول')
                            ->placeholder('admin@example.dz')
                            ->required(),
                    ]),

                Section::make('تغيير كلمة المرور')
                    ->description('اترك الحقول فارغة إذا كنت لا ترغب في تغيير كلمة المرور الحالية')
                    ->icon('heroicon-o-key')
                    ->schema([
                        $this->getPasswordFormComponent()
                            ->label('كلمة المرور الجديدة')
                            ->placeholder('أدخل كلمة المرور الجديدة (8 أحرف على الأقل)')
                            ->helperText('اترك هذا الحقل فارغاً للاحتفاظ بكلمة المرور الحالية'),

                        $this->getPasswordConfirmationFormComponent()
                            ->label('تأكيد كلمة المرور الجديدة')
                            ->placeholder('أعد كتابة كلمة المرور الجديدة للتأكيد'),
                    ]),
            ]);
    }
}
