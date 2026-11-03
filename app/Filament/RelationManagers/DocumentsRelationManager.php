<?php

namespace App\Filament\RelationManagers;

use App\Models\Document;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'الملفات والوثائق المرفقة';

    protected static ?string $modelLabel = 'وثيقة / ملف';

    protected static ?string $pluralModelLabel = 'الوثائق والملفات المرفقة';

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('عنوان الوثيقة / اسم الملف')
                    ->placeholder('مثال: شهادة ميلاد، بطاقة هوية، فاتورة الصرف، عقد كفالة...')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('document_type')
                    ->label('نوع الوثيقة')
                    ->options([
                        'شهادة_ميلاد' => 'شهادة ميلاد',
                        'شهادة_مدرسية' => 'شهادة مدرسية',
                        'بطاقة_هوية' => 'بطاقة هوية / جواز سفر',
                        'دفتر_عائلي' => 'دفتر عائلي',
                        'شهادة_وفاة' => 'شهادة وفاة الوالد',
                        'ملف_طبي' => 'تقرير / ملف طبي',
                        'فاتورة_وصل' => 'فاتورة أو سند صرف / إيصال',
                        'عقد_كفالة' => 'عقد كفالة أو إثبات تحويل بنكي',
                        'تقرير_اجتماعي' => 'تقرير تحقيق اجتماعي',
                        'صورة_شخصية' => 'صورة شخصية',
                        'أخرى' => 'وثيقة أخرى',
                    ])
                    ->default('أخرى')
                    ->required(),

                Forms\Components\FileUpload::make('storage_path')
                    ->label('تحميل الملف (صور، PDF، مستندات Word)')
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
                    ->columnSpanFull(),

                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظات خاصة بالملف')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان الوثيقة')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('document_type')
                    ->label('نوع الوثيقة')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'شهادة_ميلاد' => 'شهادة ميلاد',
                        'شهادة_مدرسية' => 'شهادة مدرسية',
                        'بطاقة_هوية' => 'بطاقة هوية',
                        'دفتر_عائلي' => 'دفتر عائلي',
                        'شهادة_وفاة' => 'شهادة وفاة',
                        'ملف_طبي' => 'ملف طبي',
                        'فاتورة_وصل' => 'فاتورة / إيصال',
                        'عقد_كفالة' => 'عقد كفالة',
                        'تقرير_اجتماعي' => 'تقرير اجتماعي',
                        'صورة_شخصية' => 'صورة شخصية',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('original_name')
                    ->label('اسم الملف')
                    ->icon('heroicon-o-paper-clip')
                    ->limit(35),

                Tables\Columns\TextColumn::make('file_size')
                    ->label('الحجم')
                    ->formatStateUsing(fn (Document $record) => $record->formatted_size),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإضافة')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('إضافة وثيقة / ملف جديد')
                    ->icon('heroicon-o-plus')
                    ->modalHeading('رفع ملف أو وثيقة جديدة')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (!empty($data['storage_path'])) {
                            $fullPath = storage_path('app/' . $data['storage_path']);
                            $data['file_name'] = basename($data['storage_path']);
                            $data['original_name'] = $data['original_name'] ?? basename($data['storage_path']);
                            if (file_exists($fullPath)) {
                                $data['file_size'] = filesize($fullPath);
                                $data['mime_type'] = mime_content_type($fullPath) ?: 'application/octet-stream';
                            } else {
                                $data['file_size'] = 0;
                                $data['mime_type'] = 'application/octet-stream';
                            }
                        }
                        $data['uploaded_by'] = auth()->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('download')
                    ->label('تحميل / فتح')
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

                Tables\Actions\DeleteAction::make()
                    ->label('حذف')
                    ->after(function (Document $record) {
                        if ($record->storage_path && Storage::disk('local')->exists($record->storage_path)) {
                            Storage::disk('local')->delete($record->storage_path);
                        }
                    }),
            ]);
    }
}
