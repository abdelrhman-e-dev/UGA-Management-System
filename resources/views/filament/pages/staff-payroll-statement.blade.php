<x-filament-panels::page>
    <x-filament::section>
        {{ $this->form }}
    </x-filament::section>

    @php($statement = $this->getStatement())

    @if ($statement)
        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <x-filament::section>
                <div class="text-sm text-gray-500 dark:text-gray-400">إجمالي المستحقات</div>
                <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format($statement['totals']['gross_total'], 2) }} ج.م
                </div>
                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $statement['totals']['items_count'] }} كشف
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-sm text-gray-500 dark:text-gray-400">السلف المخصومة</div>
                <div class="mt-1 text-2xl font-bold text-amber-600">
                    {{ number_format($statement['totals']['advances_total'], 2) }} ج.م
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-sm text-gray-500 dark:text-gray-400">إجمالي الخصومات</div>
                <div class="mt-1 text-2xl font-bold text-red-600">
                    {{ number_format($statement['totals']['deductions_total'], 2) }} ج.م
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-sm text-gray-500 dark:text-gray-400">صافي المرتبات</div>
                <div class="mt-1 text-2xl font-bold text-green-600">
                    {{ number_format($statement['totals']['net_total'], 2) }} ج.م
                </div>
            </x-filament::section>
        </div>

        <x-filament::section>
            <div class="mb-3 text-sm text-gray-500 dark:text-gray-400">
                {{ $statement['staff']->name }} — من {{ $statement['from_label'] }} إلى {{ $statement['to_label'] }}
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-max divide-y divide-gray-200 text-sm dark:divide-white/10">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">الفترة</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">الحالة</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">الأساسي</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">المكافآت</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">إضافات أخرى</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">إجمالي المستحقات</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">السلف المخصومة</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">مرحّل من السابق</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">مرحّل للشهر التالي</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">الكافتيريا</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">خصم الغياب</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">خصومات أخرى</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">إجمالي الخصومات</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">صافي الراتب</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($statement['rows'] as $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                                <td class="px-4 py-2 font-medium text-gray-900 dark:text-white">{{ $item['period_label'] }}</td>
                                <td class="px-4 py-2">
                                    <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $item['status'] === 'approved' ? 'bg-green-100 text-green-700 dark:bg-green-400/10 dark:text-green-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-400/10 dark:text-amber-400' }}">
                                        {{ $item['status_label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['base_salary'], 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['bonus'], 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['other_additions'], 2) }}</td>
                                <td class="px-4 py-2 font-semibold text-gray-900 dark:text-white">{{ number_format($item['gross_salary'], 2) }}</td>
                                <td class="px-4 py-2 text-amber-600">{{ number_format($item['advances'], 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['advance_carry_in'], 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['advance_carry_out'], 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['cafeteria_deduction'], 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['absence_deduction'], 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ number_format($item['other_deductions'], 2) }}</td>
                                <td class="px-4 py-2 text-red-600">{{ number_format($item['deductions_total'], 2) }}</td>
                                <td class="px-4 py-2 font-bold text-green-600">{{ number_format($item['net_salary'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">
                                    لا توجد كشوف مرتبات لهذا الموظف في الفترة المحددة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($statement['rows'] !== [])
                        <tfoot class="bg-gray-50 font-semibold dark:bg-white/5">
                            <tr>
                                <td colspan="2" class="px-4 py-3 text-gray-900 dark:text-white">الإجمالي</td>
                                <td class="px-4 py-3">{{ number_format($statement['totals']['base_total'], 2) }}</td>
                                <td class="px-4 py-3">{{ number_format($statement['totals']['bonus_total'], 2) }}</td>
                                <td class="px-4 py-3">{{ number_format($statement['totals']['additions_total'], 2) }}</td>
                                <td class="px-4 py-3">{{ number_format($statement['totals']['gross_total'], 2) }}</td>
                                <td class="px-4 py-3 text-amber-600">{{ number_format($statement['totals']['advances_total'], 2) }}</td>
                                <td colspan="5" class="px-4 py-3">—</td>
                                <td class="px-4 py-3 text-red-600">{{ number_format($statement['totals']['deductions_total'], 2) }}</td>
                                <td class="px-4 py-3 text-green-600">{{ number_format($statement['totals']['net_total'], 2) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </x-filament::section>
    @else
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">اختر موظفاً لعرض كشف مرتباته.</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
