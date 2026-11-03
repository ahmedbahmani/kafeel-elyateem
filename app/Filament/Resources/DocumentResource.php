<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DocumentResource\Pages;
use App\Models\Document;
use App\Models\Donation;
use App\Models\Expense;
use App\Models\Family;
use App\Models\Orphan;
use App\Models\Setting;
use App\Models\Sponsor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\Storage;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = 'الأرشيف الإلكتروني للوثائق';

    protected static ?string $modelLabel = 'وثيقة مرفقة';

    protected static ?string $pluralModelLabel = 'سجل الوثائق والمستندات';

    protected static ?string $navigationGroup = 'إدارة الوثائق والأرشيف';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معلومات المستند والملف المرفق')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('عنوان الوثيقة')
                            ->placeholder('مثال: شهادة وفاة الأب، بطاقة التعريف، فاتورة الشراء...')
                            ->required(),

                        Forms\Components\Select::make('document_type')
                            ->label('نوع الوثيقة')
                            ->options([
                                'شهادة_وفاة' => 'شهادة وفاة الأب',
                                'بطاقة_هوية' => 'بطاقة التعريف الوطنية / جواز السفر',
                                'شهادة_ميلاد' => 'شهادة ميلاد اليتيم',
                                'شهادة_مدرسية' => 'شهادة مدرسية / كشف نقاط',
                                'كشف_راتب' => 'كشف راتب / شهادة عدم العمل للولي',
                                'عقد_كفالة' => 'وثيقة أو إقرار كفالة موقع',
                                'فاتورة_وصل' => 'فاتورة أو إيصال مصروفات',
                                'صورة_شخصية' => 'صورة شمسية',
                                'أخرى' => 'وثيقة إدارية أخرى',
                            ])
                            ->default('أخرى')
                            ->required(),

                        Forms\Components\Select::make('documentable_type')
                            ->label('الجهة المربوط بها المستند')
                            ->options([
                                Orphan::class => 'يتيم',
                                Family::class => 'عائلة',
                                Sponsor::class => 'كفيل',
                                Donation::class => 'تبرع',
                                Expense::class => 'مصروف',
                            ])
                            ->reactive()
                            ->required(),

                        Forms\Components\TextInput::make('documentable_id')
                            ->label('المعرف الرقمي للسجل (ID)')
                            ->numeric()
                            ->required(),

                        Forms\Components\FileUpload::make('storage_path')
                            ->label('تحميل الملف الممسوح ضوئياً (PDF, Word, صور)')
                            ->disk('local')
                            ->directory('documents')
                            ->visibility('private')
                            ->preserveFilenames()
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                                'image/gif',
                                'image/bmp',
                            ])
                            ->maxSize(25600) // 25 MB
                            ->required()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $set('file_name', basename($state));
                                    $set('original_name', basename($state));
                                    $set('mime_type', 'application/octet-stream');
                                    $set('file_size', 0);
                                }
                            })
                            ->columnSpanFull(),

                        Forms\Components\Hidden::make('file_name')->default('file'),
                        Forms\Components\Hidden::make('original_name')->default('file'),
                        Forms\Components\Hidden::make('mime_type')->default('application/octet-stream'),
                        Forms\Components\Hidden::make('file_size')->default(0),

                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات خاصة بالمستند')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان الوثيقة')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('document_type')
                    ->label('النوع')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('documentable_type')
                    ->label('مرتبطة بـ')
                    ->formatStateUsing(fn ($state) => class_basename($state)),

                Tables\Columns\TextColumn::make('documentable_id')
                    ->label('معرف السجل'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الرفع')
                    ->date('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('document_type')
                    ->label('نوع الوثيقة')
                    ->options([
                        'شهادة_وفاة' => 'شهادة وفاة',
                        'بطاقة_هوية' => 'بطاقة هوية',
                        'شهادة_ميلاد' => 'شهادة ميلاد',
                        'شهادة_مدرسية' => 'شهادة مدرسية',
                        'فاتورة_وصل' => 'فاتورة أو إيصال',
                    ]),
            ])
            ->actions([
                Action::make('download')
                    ->label('تحميل / معاينة')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function (Document $record) {
                        $path = storage_path('app/' . $record->storage_path);
                        if (file_exists($path)) {
                            return response()->download($path, $record->original_name ?: basename($path));
                        }

                        \Filament\Notifications\Notification::make()
                            ->title('الملف غير موجود على القرص')
                            ->danger()
                            ->send();
                    }),

                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocuments::route('/'),
            'create' => Pages\CreateDocument::route('/create'),
            'edit' => Pages\EditDocument::route('/{record}/edit'),
        ];
    }
}
