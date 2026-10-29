<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'إعدادات الجمعية';

    protected static ?string $title = 'إعدادات الجمعية والطباعة';

    protected static ?string $navigationGroup = 'الأمان والنسخ الاحتياطي';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.settings-page';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'association_name' => Setting::get('association_name', 'جمعية كافل اليتيم الخيرية'),
            'association_subname' => Setting::get('association_subname', 'المكتب البلدي - ولاية الجزائر'),
            'license_number' => Setting::get('license_number', 'اعتماد ولائي رقم: 2018/452'),
            'association_address' => Setting::get('association_address', 'حي 1 نوفمبر، الجزائر العاصمة'),
            'association_phone' => Setting::get('association_phone', '021 55 44 33'),
            'association_email' => Setting::get('association_email', 'contact@kafil-elyateem.dz'),
            'bank_account' => Setting::get('bank_account', 'CCP: 001234567 Clé 89 - BNA: 002 00012 1234567890 45'),
            'currency_symbol' => Setting::get('currency_symbol', 'د.ج'),
            'receipt_header' => Setting::get('receipt_header', 'الجمهورية الجزائرية الديمقراطية الشعبية - ولاية الجزائر'),
            'receipt_footer' => Setting::get('receipt_footer', 'جزاكم الله خيراً وجعلها صدقة مقبولة في ميزان حسناتكم - هاتف الجمعية: 021 55 44 33'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('معلومات الجمعية الرسمية')
                    ->description('تظهر هذه المعلومات في أعلى التقارير وسندات القبض وبطاقات الأيتام')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('association_name')
                                ->label('اسم الجمعية')
                                ->required(),
                            TextInput::make('association_subname')
                                ->label('الفرع أو المكتب البلدي / الولائي'),
                            TextInput::make('license_number')
                                ->label('رقم الاعتماد والترخيص الرسمي')
                                ->placeholder('مثال: اعتماد ولائي رقم 2018/142'),
                            TextInput::make('currency_symbol')
                                ->label('رمز العملة')
                                ->default('د.ج')
                                ->required(),
                        ]),
                    ]),

                Section::make('معلومات الاتصال والحسابات')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('association_phone')
                                ->label('رقم الهاتف / الفاكس')
                                ->tel(),
                            TextInput::make('association_email')
                                ->label('البريد الإلكتروني')
                                ->email(),
                            TextInput::make('association_address')
                                ->label('العنوان الكامل للمقر')
                                ->columnSpan(2),
                            TextInput::make('bank_account')
                                ->label('أرقام الحسابات البنكية والبريدية (CCP / BNA / CPA)')
                                ->columnSpan(2),
                        ]),
                    ]),

                Section::make('نصوص الطباعة والوصولات')
                    ->schema([
                        TextInput::make('receipt_header')
                            ->label('الترويسة الرسمية المطبوعة'),
                        Textarea::make('receipt_footer')
                            ->label('الملاحظة التذييلية في أسفل الوثائق والسندات')
                            ->rows(2),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            Setting::set($key, (string) $value, 'general');
        }

        Notification::make()
            ->title('تم حفظ الإعدادات بنجاح')
            ->success()
            ->send();
    }
}
