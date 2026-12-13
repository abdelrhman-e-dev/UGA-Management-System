@extends('director.layout')

@section('title', 'لوحة المدير | UGA Management System')
@section('description', 'تقرير المدير الشهري لأكاديمية UGA: الإيرادات والمصروفات والاشتراكات والمتأخرات.')

@section('body')
    <div class="page">
        <header class="topbar">
            <div>
                <x-brand />
                <h1>لوحة المدير</h1>
                <p class="muted" style="margin: 6px 0 0;">عرض مالي وإداري للأكاديمية.</p>
            </div>
            <div class="topbar-actions">
                @include('director.partials.theme-switcher')

                <form method="POST" action="{{ route('director.logout') }}">
                    @csrf
                    <button type="submit" class="secondary">تسجيل الخروج</button>
                </form>
            </div>
        </header>

        <form method="GET" action="{{ route('director.report') }}" class="card filters">
            <div class="filters-grid">
                <div>
                    <label for="year">السنة</label>
                    <select id="year" name="year">
                        @foreach ($yearOptions as $option)
                            <option value="{{ $option }}" @selected($option === $report['year'])>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="month">الشهر</label>
                    <select id="month" name="month">
                        @foreach ($monthOptions as $value => $label)
                            <option value="{{ $value }}" @selected($value === $report['month'])>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="compare_year">سنة المقارنة</label>
                    <select id="compare_year" name="compare_year">
                        @foreach ($yearOptions as $option)
                            <option value="{{ $option }}" @selected($option === $report['compareYear'])>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="compare_month">شهر المقارنة</label>
                    <select id="compare_month" name="compare_month">
                        @foreach ($monthOptions as $value => $label)
                            <option value="{{ $value }}" @selected($value === $report['compareMonth'])>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filters-action">
                    <button type="submit">تطبيق</button>
                    <a href="{{ route('director.report') }}" class="reset-link">الشهر الحالي</a>
                </div>
            </div>
        </form>

        <div class="export-actions">
            <a
                class="export-link"
                href="{{ route('director.export.pdf', [
                    'year' => $report['year'],
                    'month' => $report['month'],
                    'compare_year' => $report['compareYear'],
                    'compare_month' => $report['compareMonth'],
                ]) }}"
            >تصدير PDF</a>
            <a
                class="export-link secondary"
                href="{{ route('director.export.excel', [
                    'year' => $report['year'],
                    'month' => $report['month'],
                    'compare_year' => $report['compareYear'],
                    'compare_month' => $report['compareMonth'],
                ]) }}"
            >تصدير Excel</a>
        </div>

        <div class="widgets">
            @if (in_array('current_month', $visibleWidgets, true))
                @include('director.widgets.current-month', [
                    'summary' => $report['currentMonth'],
                    'monthLabel' => $report['monthLabel'],
                    'year' => $report['year'],
                ])
            @endif

            @if (in_array('month_comparison', $visibleWidgets, true))
                @include('director.widgets.month-comparison', [
                    'comparison' => $report['monthComparison'],
                    'monthLabel' => $report['monthLabel'],
                    'year' => $report['year'],
                    'compareMonthLabel' => $report['compareMonthLabel'],
                    'compareYear' => $report['compareYear'],
                ])
            @endif

            @if (in_array('income_expense_chart', $visibleWidgets, true))
                @include('director.widgets.income-expense-chart', [
                    'chart' => $report['incomeExpenseChart'],
                    'year' => $report['year'],
                ])
            @endif

            @if (in_array('income_sources', $visibleWidgets, true))
                @include('director.widgets.income-sources', [
                    'sources' => $report['incomeSources'],
                    'total' => $report['currentMonth']['income'],
                    'monthLabel' => $report['monthLabel'],
                    'year' => $report['year'],
                ])
            @endif

            @if (in_array('expense_structure', $visibleWidgets, true))
                @include('director.widgets.expense-structure', [
                    'structure' => $report['expenseStructure'],
                    'monthLabel' => $report['monthLabel'],
                    'year' => $report['year'],
                ])
            @endif

            @if (in_array('arrears_collection', $visibleWidgets, true))
                @include('director.widgets.arrears-collection', [
                    'arrears' => $report['arrears'],
                    'monthLabel' => $report['monthLabel'],
                    'year' => $report['year'],
                ])
            @endif

            @if (in_array('payroll_summary', $visibleWidgets, true))
                @include('director.widgets.payroll-summary', [
                    'payroll' => $report['payroll'],
                    'monthLabel' => $report['monthLabel'],
                    'year' => $report['year'],
                ])
            @endif

            @if (in_array('yearly_table', $visibleWidgets, true))
                @include('director.widgets.yearly-table', [
                    'yearly' => $report['yearlyTable'],
                    'year' => $report['year'],
                ])
            @endif
        </div>
    </div>
@endsection
