<x-filament-panels::page>
    <div class="space-y-6">
        <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl">
            <h3 class="text-base font-semibold text-emerald-800 dark:text-emerald-200">
                إرشادات أمان وحفظ البيانات (100% بدون إنترنت)
            </h3>
            <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-300 leading-relaxed">
                يقوم النظام بأخذ لقطة فورية متسقة من قاعدة بيانات SQLite (باستخدام أمر <code>VACUUM INTO</code>) ودمجها مع كافة الوثائق والمستندات الممسوحة ضوئياً داخل أرشيف مضغوط واحد (.ZIP). يُرجى نسخ ملفات الأرشيف دورياً إلى قرص تخزين خارجي (USB) وحفظه في مكان آمن ومنفصل عن جهاز الحاسوب.
            </p>
        </div>

        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
            <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                <h4 class="font-bold text-gray-800 dark:text-gray-100">سجل النسخ الاحتياطية المتوفرة</h4>
                <span class="text-xs text-gray-500">المسار المحلي: <code>storage/app/backups/</code></span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-medium border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="p-3">اسم ملف الأرشيف</th>
                            <th class="p-3">الحجم</th>
                            <th class="p-3">النوع</th>
                            <th class="p-3">الحالة</th>
                            <th class="p-3">تاريخ الإنشاء</th>
                            <th class="p-3 text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse($this->getBackups() as $backup)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40 transition">
                                <td class="p-3 font-mono text-xs text-gray-800 dark:text-gray-200 font-semibold">{{ $backup->file_name }}</td>
                                <td class="p-3 text-gray-600 dark:text-gray-400">{{ $backup->formatted_size }}</td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 text-xs rounded-full {{ $backup->backup_type === 'manual' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-200' : 'bg-purple-100 text-purple-700' }}">
                                        {{ $backup->backup_type === 'manual' ? 'يدوي' : 'تلقائي' }}
                                    </span>
                                </td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 text-xs rounded-full {{ $backup->status === 'success' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200' : 'bg-red-100 text-red-700' }}">
                                        {{ $backup->status === 'success' ? 'ناجح وسليم' : 'فشل' }}
                                    </span>
                                </td>
                                <td class="p-3 text-gray-600 dark:text-gray-400">{{ $backup->created_at->format('Y-m-d H:i') }}</td>
                                <td class="p-3 text-center space-x-2 space-x-reverse">
                                    <button 
                                        wire:click="downloadBackup({{ $backup->id }})" 
                                        class="inline-flex items-center gap-1 px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs transition"
                                        title="تحميل الأرشيف إلى قرص خارجي">
                                        تحميل خارجي
                                    </button>

                                    <button 
                                        wire:click="restoreBackup({{ $backup->id }})" 
                                        wire:confirm="تنبيه أمني هام: هل أنت متأكد تماماً من رغبتك في استرجاع هذه النسخة الاحتياطية؟ سيتم أخذ لقطة أمان فورية من الوضع الحالي واستبدال البيانات بالنسخة المختارة."
                                        class="inline-flex items-center gap-1 px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded text-xs transition"
                                        title="استرجاع النظام من هذه النسخة">
                                        استرجاع
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-gray-500">
                                    لا توجد نسخ احتياطية مسجلة بعد. اضغط على زر "إنشاء نسخة احتياطية فورية الآن" أعلاه لحفظ أول نسخة متكاملة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
