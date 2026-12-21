<x-filament-panels::page>
    <x-filament::section>
        {{ $this->form }}
    </x-filament::section>

    @php($days = $this->getDays())
    @php($breakdown = $this->getBreakdown())
    @php($showOtherIncome = $days->sum('other_income') > 0)

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">إجمالي الدخل</div>
            <div class="mt-1 text-2xl font-bold text-green-600">
                {{ number_format($days->sum('income'), 2) }} ج.م
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">إجمالي المصروفات</div>
            <div class="mt-1 text-2xl font-bold text-red-600">
                {{ number_format($days->sum('expenses'), 2) }} ج.م
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">صافي الشهر</div>
            <div class="mt-1 text-2xl font-bold {{ $days->sum('net') < 0 ? 'text-red-600' : 'text-green-600' }}">
                {{ number_format($days->sum('net'), 2) }} ج.م
            </div>
        </x-filament::section>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <x-filament::section>
            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">تفصيل الدخل</div>
            <div class="mt-3 space-y-2">
                @foreach ($breakdown['income'] as $item)
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <span class="text-gray-600 dark:text-gray-300">{{ $item['label'] }}</span>
                        <span class="font-semibold text-green-600">{{ number_format($item['amount'], 2) }} ج.م</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">تفصيل المصروفات</div>
            <div class="mt-3 space-y-2">
                @foreach ($breakdown['expenses'] as $item)
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <span class="text-gray-600 dark:text-gray-300">{{ $item['label'] }}</span>
                        <span class="font-semibold text-red-600">{{ number_format($item['amount'], 2) }} ج.م</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <div class="overflow-x-auto">
            <table class="w-full min-w-max divide-y divide-gray-200 text-sm dark:divide-white/10">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">اليوم</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">التاريخ</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">اشتراكات كاش</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">اشتراكات إنستاباي</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">برايفيت</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">الكافتيريا</th>
                        @if ($showOtherIncome)
                            <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">أخرى</th>
                        @endif
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">المصروفات</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">صافي اليوم</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($days as $day)
                        <tr class="{{ $day['type'] === 'day' ? 'hover:bg-gray-50 dark:hover:bg-white/5' : 'bg-amber-50/70 dark:bg-amber-400/5' }}">
                            <td class="px-4 py-2 font-medium text-gray-900 dark:text-white">
                                {{ $day['type'] === 'day' ? $day['day'] : '—' }}
                            </td>
                            <td class="px-4 py-2 text-gray-600 dark:text-gray-300">
                                @if ($day['type'] === 'day')
                                    {{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}
                                @else
                                    <span class="font-medium text-amber-700 dark:text-amber-300">{{ $day['label'] }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 {{ $day['subscription_cash'] > 0 ? 'text-green-600' : 'text-gray-400 dark:text-gray-500' }}">
                                {{ $day['subscription_cash'] > 0 ? number_format($day['subscription_cash'], 2).' ج.م' : '—' }}
                            </td>
                            <td class="px-4 py-2 {{ $day['subscription_instapay'] > 0 ? 'text-green-600' : 'text-gray-400 dark:text-gray-500' }}">
                                {{ $day['subscription_instapay'] > 0 ? number_format($day['subscription_instapay'], 2).' ج.م' : '—' }}
                            </td>
                            <td class="px-4 py-2 {{ $day['private_income'] > 0 ? 'text-green-600' : 'text-gray-400 dark:text-gray-500' }}">
                                {{ $day['private_income'] > 0 ? number_format($day['private_income'], 2).' ج.م' : '—' }}
                            </td>
                            <td class="px-4 py-2 {{ $day['cafeteria_income'] > 0 ? 'text-green-600' : 'text-gray-400 dark:text-gray-500' }}">
                                {{ $day['cafeteria_income'] > 0 ? number_format($day['cafeteria_income'], 2).' ج.م' : '—' }}
                            </td>
                            @if ($showOtherIncome)
                                <td class="px-4 py-2 {{ $day['other_income'] > 0 ? 'text-green-600' : 'text-gray-400 dark:text-gray-500' }}">
                                    {{ $day['other_income'] > 0 ? number_format($day['other_income'], 2).' ج.م' : '—' }}
                                </td>
                            @endif
                            <td class="px-4 py-2 text-red-600">{{ number_format($day['expenses'], 2) }} ج.م</td>
                            <td class="px-4 py-2 font-semibold {{ $day['net'] < 0 ? 'text-red-600' : ($day['net'] > 0 ? 'text-green-600' : 'text-gray-500') }}">
                                {{ number_format($day['net'], 2) }} ج.م
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
