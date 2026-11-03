<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;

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
                    ->description('لتغيير كلمة المرور، يرجى إدخال كلمة المرور الحالية ثم الجديدة وتأكيدها (اترك الحقول فارغة إذا كنت لا ترغب في التغيير)')
                    ->icon('heroicon-o-key')
                    ->schema([
                        TextInput::make('current_password')
                            ->label('كلمة المرور الحالية')
                            ->placeholder('أدخل كلمة المرور الحالية للتحقق')
                            ->password()
                            ->revealable(filament()->arePasswordsRevealable())
                            ->autocomplete('current-password')
                            ->dehydrated(false)
                            ->required(fn (Get $get): bool => filled($get('password')) || filled($get('passwordConfirmation')))
                            ->rules([
                                fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                                    if (filled($value)) {
                                        $user = $this->getUser();
                                        if (! $user || ! Hash::check($value, $user->password)) {
                                            $fail('كلمة المرور الحالية غير صحيحة.');
                                        }
                                    }
                                },
                            ])
                            ->validationMessages([
                                'required' => 'يرجى إدخال كلمة المرور الحالية لتأكيد التغيير.',
                            ])
                            ->helperText('مطلوبة للتحقق قبل قبول كلمة المرور الجديدة'),

                        $this->getPasswordFormComponent()
                            ->label('كلمة المرور الجديدة')
                            ->placeholder('أدخل كلمة المرور الجديدة (8 أحرف على الأقل)')
                            ->required(fn (Get $get): bool => filled($get('current_password')) || filled($get('passwordConfirmation')))
                            ->validationMessages([
                                'required' => 'يرجى إدخال كلمة المرور الجديدة.',
                                'same' => 'تأكيد كلمة المرور غير متطابق مع كلمة المرور الجديدة.',
                            ])
                            ->helperText('اترك هذا الحقل فارغاً للاحتفاظ بكلمة المرور الحالية'),

                        $this->getPasswordConfirmationFormComponent()
                            ->label('تأكيد كلمة المرور الجديدة')
                            ->placeholder('أعد كتابة كلمة المرور الجديدة للتأكيد')
                            ->visible(true)
                            ->required(fn (Get $get): bool => filled($get('current_password')) || filled($get('password')))
                            ->validationMessages([
                                'required' => 'يرجى إعادة إدخال كلمة المرور الجديدة للتأكيد.',
                            ]),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['current_password'], $data['passwordConfirmation']);

        return parent::mutateFormDataBeforeSave($data);
    }

    protected function afterSave(): void
    {
        $this->data['current_password'] = null;
        $this->data['password'] = null;
        $this->data['passwordConfirmation'] = null;
    }
}
