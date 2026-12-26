<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تقرير المدير</title>
    <style>
        body {
            font-family: xbriyaz, sans-serif;
            font-size: 11px;
            color: #111827;
        }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 0 0 6px; }
        .muted { color: #6b7280; }
        .section { margin-bottom: 14px; page-break-inside: avoid; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; text-align: right; }
        th { background: #f3f4f6; font-weight: bold; }
        .center { text-align: center; }
        .success { color: #047857; }
        .danger { color: #b91c1c; }
        .empty { color: #6b7280; }
    </style>
</head>
<body>
    <h1>تقرير المدير</h1>
    <p class="muted">
        {{ $report['monthLabel'] }} {{ $report['year'] }}
        @if (in_array('month_comparison', $visibleWidgets, true))
            — مقارنة مع {{ $report['compareMonthLabel'] }} {{ $report['compareYear'] }}
        @endif
    </p>

    @if (in_array('current_month', $visibleWidgets, true))
        @php($summary = $report['currentMonth'])
        <div class="section">
            <h2>ملخص {{ $report['monthLabel'] }} {{ $report['year'] }}</h2>
            <table>
                <tbody>
                    <tr><th>الإيرادات</th><td>{{ number_format($summary['income'], 2) }}</td><th>اشتراكات</th><td>{{ number_format($summary['subscriptionIncome'], 2) }}</td></tr>
                    <tr><th>اشتراكات كاش</th><td>{{ number_format($summary['subscriptionCash'], 2) }}</td><th>اشتراكات إنستاباي</th><td>{{ number_format($summary['subscriptionInstapay'], 2) }}</td></tr>
                    <tr><th>إيرادات أخرى</th><td>{{ number_format($summary['otherIncome'], 2) }}</td><th>المصروفات</th><td>{{ number_format($summary['expenses'], 2) }}</td></tr>
                    <tr><th>رواتب</th><td>{{ number_format($summary['salaryExpenses'], 2) }}</td><th>مصروفات تشغيلية</th><td>{{ number_format($summary['operatingExpenses'], 2) }}</td></tr>
                    <tr><th>صافي الشهر</th><td class="{{ $summary['net'] >= 0 ? 'success' : 'danger' }}">{{ number_format($summary['net'], 2) }}</td><th>اشتراكات الشهر</th><td>{{ $summary['subscriptionCount'] }}</td></tr>
                    <tr><th>المتوقع</th><td>{{ number_format($summary['required'], 2) }}</td><th>المحصّل</th><td>{{ number_format($summary['collected'], 2) }}</td></tr>
                    <tr><th>المتأخرات</th><td>{{ number_format($summary['arrears'], 2) }}</td><th>نسبة التحصيل</th><td>{{ number_format($summary['collectionRate'], 1) }}%</td></tr>
                    <tr><th>اللاعبون النشطون</th><td>{{ $summary['activePlayers'] }}</td><th>الموظفون النشطون</th><td>{{ $summary['activeStaff'] }}</td></tr>
                </tbody>
            </table>
        </div>
    @endif

    @if (in_array('month_comparison', $visibleWidgets, true))
        @php($comparison = $report['monthComparison'])
        <div class="section">
            <h2>مقارنة الشهرين</h2>
            <table>
                <thead>
                    <tr>
                        <th>البند</th>
                        <th>{{ $report['monthLabel'] }} {{ $report['year'] }}</th>
                        <th>{{ $report['compareMonthLabel'] }} {{ $report['compareYear'] }}</th>
                        <th>الفرق</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['income' => 'الإيرادات', 'expenses' => 'المصروفات', 'net' => 'الصافي', 'collected' => 'المحصّل', 'arrears' => 'المتأخرات'] as $key => $label)
                        <tr>
                            <th>{{ $label }}</th>
                            <td>{{ number_format($comparison['current'][$key], 2) }}</td>
                            <td>{{ number_format($comparison['compare'][$key], 2) }}</td>
                            <td class="{{ $comparison['delta'][$key] >= 0 ? 'success' : 'danger' }}">{{ number_format($comparison['delta'][$key], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (in_array('income_expense_chart', $visibleWidgets, true))
        <div class="section">
            <h2>حركة الإيرادات والمصروفات ({{ $report['year'] }})</h2>
            <table>
                <thead>
                    <tr><th>الشهر</th><th>الإيرادات</th><th>المصروفات</th><th>الصافي</th></tr>
                </thead>
                <tbody>
                    @foreach ($report['incomeExpenseChart'] as $month)
                        <tr>
                            <th>{{ $month['label'] }}</th>
                            <td>{{ number_format($month['income'], 2) }}</td>
                            <td>{{ number_format($month['expenses'], 2) }}</td>
                            <td class="{{ $month['net'] >= 0 ? 'success' : 'danger' }}">{{ number_format($month['net'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (in_array('income_sources', $visibleWidgets, true))
        <div class="section">
            <h2>مصادر الإيرادات</h2>
            @if ($report['incomeSources'] === [])
                <p class="empty">لا توجد إيرادات مسجلة لهذا الشهر.</p>
            @else
                <table>
                    <thead>
                        <tr><th>المصدر</th><th>المبلغ</th><th>النسبة</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($report['incomeSources'] as $source)
                            <tr>
                                <th>{{ $source['label'] }}</th>
                                <td>{{ number_format($source['amount'], 2) }}</td>
                                <td>{{ number_format($source['percent'], 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    @if (in_array('expense_structure', $visibleWidgets, true))
        @php($structure = $report['expenseStructure'])
        <div class="section">
            <h2>هيكل المصروفات ونسبة الرواتب</h2>
            @if ($structure['items'] === [])
                <p class="empty">لا توجد مصروفات مسجلة لهذا الشهر.</p>
            @else
                <table>
                    <thead>
                        <tr><th>البند</th><th>المبلغ</th><th>النسبة</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($structure['items'] as $item)
                            <tr>
                                <th>{{ $item['label'] }}</th>
                                <td>{{ number_format($item['amount'], 2) }}</td>
                                <td>{{ number_format($item['percent'], 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            <table>
                <tbody>
                    <tr><th>نسبة الرواتب</th><td>{{ number_format($structure['salaryPercent'], 1) }}%</td></tr>
                    <tr><th>إجمالي المصروفات</th><td>{{ number_format($structure['total'], 2) }}</td></tr>
                </tbody>
            </table>
        </div>
    @endif

    @if (in_array('arrears_collection', $visibleWidgets, true))
        @php($arrears = $report['arrears'])
        <div class="section">
            <h2>المتأخرات ونسبة التحصيل</h2>
            <table>
                <tbody>
                    <tr><th>المطلوب</th><td>{{ number_format($arrears['required'], 2) }}</td></tr>
                    <tr><th>المحصّل</th><td>{{ number_format($arrears['collected'], 2) }}</td></tr>
                    <tr><th>المحصّل كاش</th><td>{{ number_format($arrears['cashCollected'], 2) }}</td></tr>
                    <tr><th>المحصّل إنستاباي</th><td>{{ number_format($arrears['instapayCollected'], 2) }}</td></tr>
                    <tr><th>الخصومات</th><td>{{ number_format($arrears['discount'], 2) }}</td></tr>
                    <tr><th>المتأخرات</th><td>{{ number_format($arrears['arrears'], 2) }}</td></tr>
                    <tr><th>نسبة التحصيل</th><td>{{ number_format($arrears['collectionRate'], 1) }}%</td></tr>
                    <tr><th>عدد الاشتراكات</th><td>{{ $arrears['subscriptionCount'] }}</td></tr>
                    <tr><th>اشتراكات متأخرة</th><td>{{ $arrears['unpaidCount'] }}</td></tr>
                </tbody>
            </table>
        </div>
    @endif

    @if (in_array('payroll_summary', $visibleWidgets, true))
        @php($payroll = $report['payroll'])
        <div class="section">
            <h2>ملخص الرواتب</h2>
            @if (! $payroll['exists'])
                <p class="empty">لا يوجد كشف رواتب لهذا الشهر.</p>
            @else
                <table>
                    <tbody>
                        <tr><th>الحالة</th><td>{{ $payroll['status'] }}</td></tr>
                        <tr><th>عدد الموظفين</th><td>{{ $payroll['items_count'] }}</td></tr>
                        <tr><th>إجمالي المستحقات</th><td>{{ number_format($payroll['gross_total'], 2) }}</td></tr>
                        <tr><th>السلف المخصومة</th><td>{{ number_format($payroll['advances_total'], 2) }}</td></tr>
                        <tr><th>إجمالي الصافي</th><td>{{ number_format($payroll['net_total'], 2) }}</td></tr>
                        <tr><th>الأساسي</th><td>{{ number_format($payroll['base_total'], 2) }}</td></tr>
                        <tr><th>البدلات</th><td>{{ number_format($payroll['bonus_total'] + $payroll['additions_total'], 2) }}</td></tr>
                        <tr><th>الخصومات</th><td>{{ number_format($payroll['deductions_total'], 2) }}</td></tr>
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    @if (in_array('yearly_table', $visibleWidgets, true))
        @php($yearly = $report['yearlyTable'])
        <div class="section">
            <h2>الجدول السنوي {{ $report['year'] }}</h2>
            <table>
                <thead>
                    <tr>
                        <th>الشهر</th>
                        <th>الإيرادات</th>
                        <th>المصروفات</th>
                        <th>الصافي</th>
                        <th>المطلوب</th>
                        <th>المحصّل</th>
                        <th>المتأخرات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($yearly['rows'] as $month)
                        <tr>
                            <th>{{ $month['label'] }}</th>
                            <td>{{ number_format($month['income'], 2) }}</td>
                            <td>{{ number_format($month['expenses'], 2) }}</td>
                            <td class="{{ $month['net'] >= 0 ? 'success' : 'danger' }}">{{ number_format($month['net'], 2) }}</td>
                            <td>{{ number_format($month['required'], 2) }}</td>
                            <td>{{ number_format($month['collected'], 2) }}</td>
                            <td>{{ number_format($month['arrears'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th>الإجمالي</th>
                        <th>{{ number_format($yearly['totals']['income'], 2) }}</th>
                        <th>{{ number_format($yearly['totals']['expenses'], 2) }}</th>
                        <th>{{ number_format($yearly['totals']['net'], 2) }}</th>
                        <th>{{ number_format($yearly['totals']['required'], 2) }}</th>
                        <th>{{ number_format($yearly['totals']['collected'], 2) }}</th>
                        <th>{{ number_format($yearly['totals']['arrears'], 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</body>
</html>
