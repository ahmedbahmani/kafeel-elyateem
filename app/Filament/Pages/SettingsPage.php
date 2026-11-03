<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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

    protected static ?string $title = 'إعدادات الجمعية وتخصيص النظام';

    protected static ?string $navigationGroup = 'الأمان والنسخ الاحتياطي';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.settings-page';

    public ?array $data = [];

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public function mount(): void
    {
        $this->form->fill([
            // Paramètres généraux de l'association
            'association_name' => Setting::get('association_name', 'جمعية كافل اليتيم الخيرية'),
            'association_subname' => Setting::get('association_subname', 'المكتب البلدي - ولاية الجزائر'),
            'license_number' => Setting::get('license_number', 'اعتماد ولائي رقم: 2018/452'),
            'association_address' => Setting::get('association_address', 'حي 1 نوفمبر، الجزائر العاصمة'),
            'association_phone' => Setting::get('association_phone', '021 55 44 33'),
            'association_email' => Setting::get('association_email', 'contact@kafil-elyateem.dz'),
            'bank_account' => Setting::get('bank_account', 'CCP: 001234567 Clé 89 - BNA: 002 00012 1234567890 45'),
            'currency_symbol' => Setting::get('currency_symbol', 'دج'),
            'receipt_header' => Setting::get('receipt_header', 'الجمهورية الجزائرية الديمقراطية الشعبية - ولاية الجزائر'),
            'receipt_footer' => Setting::get('receipt_footer', 'جزاكم الله خيراً وجعلها صدقة مقبولة في ميزان حسناتكم - هاتف الجمعية: 021 55 44 33'),

            // Activation / Désactivation des sections du menu (Groupes)
            'menu_group_beneficiaries' => Setting::getBool('menu_group_beneficiaries', true),
            'menu_group_sponsorships' => Setting::getBool('menu_group_sponsorships', true),
            'menu_group_donations' => Setting::getBool('menu_group_donations', true),
            'menu_group_expenses' => Setting::getBool('menu_group_expenses', true),
            'menu_group_reports' => Setting::getBool('menu_group_reports', true),
            'menu_group_documents' => Setting::getBool('menu_group_documents', true),
            'menu_group_security' => Setting::getBool('menu_group_security', true),

            // Activation / Désactivation des éléments spécifiques du menu
            'menu_item_orphans' => Setting::getBool('menu_item_orphans', true),
            'menu_item_families' => Setting::getBool('menu_item_families', true),
            'menu_item_guardians' => Setting::getBool('menu_item_guardians', true),

            'menu_item_sponsors' => Setting::getBool('menu_item_sponsors', true),
            'menu_item_sponsorships' => Setting::getBool('menu_item_sponsorships', true),
            'menu_item_sponsorship_payments' => Setting::getBool('menu_item_sponsorship_payments', true),

            'menu_item_donations' => Setting::getBool('menu_item_donations', true),
            'menu_item_donors' => Setting::getBool('menu_item_donors', true),

            'menu_item_expenses' => Setting::getBool('menu_item_expenses', true),
            'menu_item_expense_categories' => Setting::getBool('menu_item_expense_categories', true),

            'menu_item_financial_overview' => Setting::getBool('menu_item_financial_overview', true),

            'menu_item_documents' => Setting::getBool('menu_item_documents', true),

            'menu_item_backups' => Setting::getBool('menu_item_backups', true),
            'menu_item_audit_logs' => Setting::getBool('menu_item_audit_logs', true),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('SettingsTabs')
                    ->tabs([
                        Tab::make('معلومات الجمعية والطباعة')
                            ->icon('heroicon-o-building-office-2')
                            ->schema([
                                Placeholder::make('admin_profile_shortcut')
                                    ->label('حساب المشرف والمسؤول الحالي')
                                    ->content(new \Illuminate\Support\HtmlString('
                                        <div style="display:flex; justify-content:space-between; align-items:center; background-color: #ecfdf5; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 8px;">
                                            <span style="color:#065f46; font-size:13px; font-weight:600;">هل ترغب في تغيير صورتك الشخصية (Avatar)، بريدك الإلكتروني أو كلمة المرور؟</span>
                                            <a href="' . url('/admin/profile') . '" style="background-color:#059669; color:#ffffff; padding:6px 14px; border-radius:6px; font-size:12px; font-weight:bold; text-decoration:none;">
                                                تعديل الحساب الشخصي وكلمة المرور &larr;
                                            </a>
                                        </div>
                                    ')),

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
                                                ->default('دج')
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
                            ]),

                        Tab::make('تخصيص القائمة الجانبية (الأقسام)')
                            ->icon('heroicon-o-adjustments-horizontal')
                            ->schema([
                                Placeholder::make('menu_guide')
                                    ->label('تعليمات تخصيص القائمة الجانبية')
                                    ->content('قم بتفعيل أو تعطيل الأقسام والصفحات التي تحتاجها جمعيتك في القائمة الجانبية. عند إلغاء تفعيل أي قسم، سيتم إخفاؤه بالكامل لتسهيل تجربة العمل اليومية. صفحة الإعدادات تبقى دائماً مفعلة للمسؤول.'),

                                Section::make('التقارير والمتابعة العامة')
                                    ->description('الميزانية، التحليل المالي، وميزان العمليات')
                                    ->icon('heroicon-o-chart-pie')
                                    ->schema([
                                        Toggle::make('menu_group_reports')
                                            ->label('تفعيل قسم التقارير والمتابعة المالية')
                                            ->helperText('عند التعطيل، يختفي قسم التقارير من القائمة الجانبية')
                                            ->live(),
                                        Grid::make(1)->schema([
                                            Toggle::make('menu_item_financial_overview')
                                                ->label('الملخص المالي والتحليل')
                                                ->disabled(fn (callable $get) => !$get('menu_group_reports')),
                                        ]),
                                    ]),

                                Section::make('إدارة المداخيل والتبرعات')
                                    ->description('سجل المتبرعين، التبرعات النقدية والعينية، ووصولات القبض')
                                    ->icon('heroicon-o-gift')
                                    ->schema([
                                        Toggle::make('menu_group_donations')
                                            ->label('تفعيل قسم إدارة المداخيل والتبرعات بالكامل')
                                            ->helperText('عند التعطيل، يختفي قسم التبرعات بالكامل من القائمة الجانبية')
                                            ->live(),
                                        Grid::make(2)->schema([
                                            Toggle::make('menu_item_donations')
                                                ->label('سجل التبرعات والوصولات')
                                                ->disabled(fn (callable $get) => !$get('menu_group_donations')),
                                            Toggle::make('menu_item_donors')
                                                ->label('سجل المتبرعين')
                                                ->disabled(fn (callable $get) => !$get('menu_group_donations')),
                                        ]),
                                    ]),

                                Section::make('إدارة النفقات والمصاريف')
                                    ->description('تسجيل سندات الصرف، أبواب النفقات، ومصاريف الأنشطة')
                                    ->icon('heroicon-o-arrow-trending-down')
                                    ->schema([
                                        Toggle::make('menu_group_expenses')
                                            ->label('تفعيل قسم إدارة النفقات والمصاريف بالكامل')
                                            ->helperText('عند التعطيل، يختفي قسم المصاريف بالكامل من القائمة الجانبية')
                                            ->live(),
                                        Grid::make(2)->schema([
                                            Toggle::make('menu_item_expenses')
                                                ->label('سجل المصاريف والنفقات')
                                                ->disabled(fn (callable $get) => !$get('menu_group_expenses')),
                                            Toggle::make('menu_item_expense_categories')
                                                ->label('أبواب وتصنيفات المصاريف')
                                                ->disabled(fn (callable $get) => !$get('menu_group_expenses')),
                                        ]),
                                    ]),

                                Section::make('إدارة المستفيدين والعائلات')
                                    ->description('إدارة ملفات الأيتام، بطاقات المستفيدين، وأولياء الأمور')
                                    ->icon('heroicon-o-user-group')
                                    ->schema([
                                        Toggle::make('menu_group_beneficiaries')
                                            ->label('تفعيل قسم المستفيدين والعائلات بالكامل')
                                            ->helperText('عند التعطيل، يختفي قسم المستفيدين بالكامل من القائمة الجانبية')
                                            ->live(),
                                        Grid::make(3)->schema([
                                            Toggle::make('menu_item_orphans')
                                                ->label('سجل الأيتام')
                                                ->disabled(fn (callable $get) => !$get('menu_group_beneficiaries')),
                                            Toggle::make('menu_item_families')
                                                ->label('ملفات العائلات')
                                                ->disabled(fn (callable $get) => !$get('menu_group_beneficiaries')),
                                            Toggle::make('menu_item_guardians')
                                                ->label('أولياء الأمور')
                                                ->disabled(fn (callable $get) => !$get('menu_group_beneficiaries')),
                                        ]),
                                    ]),

                                Section::make('إدارة الكفلاء والكفالات')
                                    ->description('إدارة الكفلاء، عقود الكفالة، ومتابعة سداد الكفالات الدورية')
                                    ->icon('heroicon-o-heart')
                                    ->schema([
                                        Toggle::make('menu_group_sponsorships')
                                            ->label('تفعيل قسم إدارة الكفلاء والكفالات بالكامل')
                                            ->helperText('عند التعطيل، يختفي قسم الكفلاء بالكامل من القائمة الجانبية')
                                            ->live(),
                                        Grid::make(3)->schema([
                                            Toggle::make('menu_item_sponsors')
                                                ->label('سجل الكفلاء')
                                                ->disabled(fn (callable $get) => !$get('menu_group_sponsorships')),
                                            Toggle::make('menu_item_sponsorships')
                                                ->label('عقود الكفالة')
                                                ->disabled(fn (callable $get) => !$get('menu_group_sponsorships')),
                                            Toggle::make('menu_item_sponsorship_payments')
                                                ->label('مدفوعات الكفالات')
                                                ->disabled(fn (callable $get) => !$get('menu_group_sponsorships')),
                                        ]),
                                    ]),

                                Section::make('الأمان والنسخ الاحتياطي')
                                    ->description('سجل الرقابة وحركات المستخدمين، والنسخ الاحتياطي لقاعدة البيانات')
                                    ->icon('heroicon-o-shield-check')
                                    ->schema([
                                        Toggle::make('menu_group_security')
                                            ->label('تفعيل أدوات الأمان والنسخ الاحتياطي')
                                            ->helperText('صفحة الإعدادات تبقى دائماً متاحة للمسؤول في القائمة')
                                            ->live(),
                                        Grid::make(2)->schema([
                                            Toggle::make('menu_item_backups')
                                                ->label('النسخ الاحتياطي والاسترجاع')
                                                ->disabled(fn (callable $get) => !$get('menu_group_security')),
                                            Toggle::make('menu_item_audit_logs')
                                                ->label('سجل الرقابة والتدقيق')
                                                ->disabled(fn (callable $get) => !$get('menu_group_security')),
                                        ]),
                                    ]),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            $group = str_starts_with($key, 'menu_') ? 'menu' : 'general';
            Setting::set($key, $value, $group);
        }

        Setting::clearRuntimeCache();

        Notification::make()
            ->title('تم حفظ الإعدادات بنجاح وتحديث القائمة الجانبية')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }
}
