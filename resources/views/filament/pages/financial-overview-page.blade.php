<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Date filters -->
        <div class="p-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-sm">
            <h4 class="font-bold text-gray-800 dark:text-gray-100 mb-3 text-sm">تصفية التقرير المالي حسب الفترة الزمنية:</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">من تاريخ:</label>
                    <input type="date" wire:model.live="start_date" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-800 rounded-lg shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">إلى تاريخ:</label>
                    <input type="date" wire:model.live="end_date" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-800 rounded-lg shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
            </div>
        </div>

        @php $summary = $this->summary; @endphp

        <!-- Key Financial Metrics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="p-5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl">
                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">مجموع المقبوضات المالية الإجمالية</span>
                <div class="mt-2 text-2xl font-black text-emerald-800 dark:text-emerald-200" dir="ltr" style="text-align: right;">
                    <span class="montant-ltr" dir="ltr">{{ $summary['total_received_formatted'] }}</span>
                </div>
                <div class="mt-2 text-xs text-emerald-600 dark:text-emerald-400 space-y-1">
                    <div>تبرعات: <span class="montant-ltr font-semibold" dir="ltr">{{ $summary['donations_formatted'] }}</span></div>
                    <div>كفالات: <span class="montant-ltr font-semibold" dir="ltr">{{ $summary['sponsorship_payments_formatted'] }}</span></div>
                </div>
            </div>

            <div class="p-5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-xl">
                <span class="text-xs font-semibold text-rose-700 dark:text-rose-300">مجموع المصاريف والنفقات الصادرة</span>
                <div class="mt-2 text-2xl font-black text-rose-800 dark:text-rose-200" dir="ltr" style="text-align: right;">
                    <span class="montant-ltr" dir="ltr">{{ $summary['expenses_formatted'] }}</span>
                </div>
                <p class="mt-2 text-xs text-rose-600 dark:text-rose-400">
                    المصاريف الإدارية، المساعدات، وكفالات الأيتام
                </p>
            </div>

            <div class="p-5 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl">
                <span class="text-xs font-semibold text-blue-700 dark:text-blue-300">الرصيد المالي المتاح الفعلي (Net Funds)</span>
                <div class="mt-2 text-2xl font-black {{ $summary['net_balance'] >= 0 ? 'text-blue-800 dark:text-blue-200' : 'text-red-700' }}" dir="ltr" style="text-align: right;">
                    <span class="montant-ltr" dir="ltr">{{ $summary['net_balance_formatted'] }}</span>
                </div>
                <p class="mt-2 text-xs text-blue-600 dark:text-blue-400">
                    السيولة الصافية المحسوبة من واقع العمليات المؤكدة
                </p>
            </div>
        </div>

        <!-- Breakdown Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm space-y-4">
                <h4 class="font-bold text-gray-800 dark:text-gray-100 border-b border-gray-200 dark:border-gray-800 pb-2 text-sm">
                    تفصيل صناديق التبرعات:
                </h4>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-600 dark:text-gray-400">الصندوق العام (غير مقيد):</span>
                        <span class="font-bold text-gray-800 dark:text-gray-200 montant-ltr" dir="ltr">{{ $summary['unrestricted_donations_formatted'] }}</span>
                    </div>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-600 dark:text-gray-400">الصناديق المقيدة (أغراض مخصصة):</span>
                        <span class="font-bold text-amber-600 dark:text-amber-400 montant-ltr" dir="ltr">{{ $summary['restricted_donations_formatted'] }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm space-y-4">
                <h4 class="font-bold text-gray-800 dark:text-gray-100 border-b border-gray-200 dark:border-gray-800 pb-2 text-sm">
                    التبرعات العينية (منفصلة عن السيولة النقدية):
                </h4>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-600 dark:text-gray-400">عدد التبرعات العينية المستلمة:</span>
                        <span class="font-bold text-gray-800 dark:text-gray-200">{{ $summary['in_kind_count'] }} تبرع عيني</span>
                    </div>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-600 dark:text-gray-400">القيمة المالية التقديرية الإجمالية:</span>
                        <span class="font-bold text-purple-600 dark:text-purple-400 montant-ltr" dir="ltr">{{ $summary['in_kind_estimated_formatted'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
