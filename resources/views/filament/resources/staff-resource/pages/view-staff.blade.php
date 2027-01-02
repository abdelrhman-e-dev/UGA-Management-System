<x-filament-panels::page>
    @php($profile = $this->getProfile())

    <div dir="rtl" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <x-filament::section>
                <div class="flex flex-col items-center gap-4 text-center">
                    @if ($profile['photo'] !== null)
                        <img
                            src="{{ $profile['photo'] }}"
                            alt="{{ $profile['name'] ?? 'الصورة الشخصية' }}"
                            class="h-40 w-40 rounded-full border-4 border-white object-cover shadow-lg ring-1 ring-gray-200 dark:border-gray-800 dark:ring-white/10"
                        >
                    @endif

                    <div>
                        @if ($profile['name'] !== null)
                            <h2 class="text-2xl font-bold text-gray-950 dark:text-white">
                                {{ $profile['name'] }}
                            </h2>
                        @endif

                        @if ($profile['role'] !== null || $profile['job_grade'] !== null)
                            <div class="mt-3 flex flex-wrap justify-center gap-2">
                                @if ($profile['role'] !== null)
                                    <x-filament::badge color="primary">
                                        {{ $profile['role'] }}
                                    </x-filament::badge>
                                @endif

                                @if ($profile['job_grade'] !== null)
                                    <x-filament::badge color="gray">
                                        {{ $profile['job_grade'] }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                @if ($profile['base_salary'] !== null)
                    <div class="mt-6 rounded-xl bg-gray-50 p-4 text-center dark:bg-white/5">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            الراتب الأساسي
                        </p>
                        <p class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                            {{ number_format($profile['base_salary'], 2) }}
                            <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">ج.م</span>
                        </p>
                    </div>
                @endif
            </x-filament::section>
        </div>

        <div class="space-y-6 lg:col-span-2">
            @if ($profile['phone'] !== null || $profile['phone_2'] !== null || $profile['address'] !== null)
                <x-filament::section>
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                        بيانات التواصل
                    </h3>

                    <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @if ($profile['phone'] !== null)
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5">
                                <dt class="text-sm text-gray-500 dark:text-gray-400">رقم الهاتف</dt>
                                <dd class="mt-1 font-semibold text-gray-950 dark:text-white">
                                    <span dir="ltr">{{ $profile['phone'] }}</span>
                                </dd>
                            </div>
                        @endif

                        @if ($profile['phone_2'] !== null)
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5">
                                <dt class="text-sm text-gray-500 dark:text-gray-400">رقم الهاتف الإضافي</dt>
                                <dd class="mt-1 font-semibold text-gray-950 dark:text-white">
                                    <span dir="ltr">{{ $profile['phone_2'] }}</span>
                                </dd>
                            </div>
                        @endif

                        @if ($profile['address'] !== null)
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 sm:col-span-2 dark:border-white/10 dark:bg-white/5">
                                <dt class="text-sm text-gray-500 dark:text-gray-400">العنوان</dt>
                                <dd class="mt-1 whitespace-pre-line font-semibold text-gray-950 dark:text-white">
                                    {{ $profile['address'] }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </x-filament::section>
            @endif

            @if ($profile['teams'] !== null)
                <x-filament::section>
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                        الفرق المعينة
                    </h3>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($profile['teams'] as $team)
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5">
                                <p class="font-semibold text-gray-950 dark:text-white">
                                    {{ $team['name'] }}
                                </p>

                                @if ($team['description'] !== null)
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        {{ $team['description'] }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            @if ($profile['groups'] !== null)
                <x-filament::section>
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                        المجموعات التدريبية
                    </h3>

                    <ul class="mt-4 space-y-3">
                        @foreach ($profile['groups'] as $group)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5">
                                <span class="font-semibold text-gray-950 dark:text-white">
                                    {{ $group['name'] }}
                                </span>

                                @if ($group['team'] !== null)
                                    <x-filament::badge color="gray">
                                        {{ $group['team'] }}
                                    </x-filament::badge>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-filament::section>
            @endif
        </div>
    </div>
</x-filament-panels::page>
