<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>كشف مرتبات {{ $monthLabel }} {{ $payroll->year }}</title>
    <style>
        body { font-family: xbriyaz, sans-serif; font-size: 8px; color: #111827; }
        h1 { font-size: 17px; margin: 0 0 4px; }
        .meta { color: #4b5563; margin: 0 0 8px; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 5px; text-align: right; }
        th { background: #f3f4f6; font-weight: bold; }
        tfoot th, tfoot td { background: #e2e8f0; font-weight: bold; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <h1>كشف مرتبات {{ $monthLabel }} {{ $payroll->year }}</h1>
    <p class="meta">
        الحالة: {{ $payroll->status->getLabel() }}
        — عدد الموظفين: {{ $summary['items_count'] }}
        — إجمالي المستحقات: {{ number_format($summary['gross_total'], 2) }} ج.م
        — السلف المخصومة: {{ number_format($summary['advances_total'], 2) }} ج.م
        — صافي الرواتب: {{ number_format($summary['net_total'], 2) }} ج.م
    </p>
    <table>
        <thead>
            <tr>
                <th>الموظف</th>
                <th>الأساسي</th>
                <th>المكافآت</th>
                <th>إضافات أخرى</th>
                <th>إجمالي المستحقات</th>
                <th>السلف المخصومة</th>
                <th>مرحّل من السابق</th>
                <th>مرحّل للشهر التالي</th>
                <th>الكافتيريا</th>
                <th>خصم الغياب</th>
                <th>خصومات أخرى</th>
                <th>إجمالي الخصومات</th>
                <th>صافي الراتب</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items->sortBy(fn ($item) => $item->staff?->name ?? '') as $item)
                @php
                    $gross = (float) $item->base_salary + (float) $item->bonus + (float) $item->other_additions;
                    $deductions = (float) $item->advances + (float) $item->cafeteria_deduction + (float) $item->absence_deduction + (float) $item->other_deductions;
                @endphp
                <tr>
                    <td>{{ $item->staff?->name ?? '—' }}</td>
                    <td>{{ number_format((float) $item->base_salary, 2) }}</td>
                    <td>{{ number_format((float) $item->bonus, 2) }}</td>
                    <td>{{ number_format((float) $item->other_additions, 2) }}</td>
                    <td>{{ number_format($gross, 2) }}</td>
                    <td>{{ number_format((float) $item->advances, 2) }}</td>
                    <td>{{ number_format((float) $item->advance_carry_in, 2) }}</td>
                    <td>{{ number_format((float) $item->advance_carry_out, 2) }}</td>
                    <td>{{ number_format((float) $item->cafeteria_deduction, 2) }}</td>
                    <td>{{ number_format((float) $item->absence_deduction, 2) }}</td>
                    <td>{{ number_format((float) $item->other_deductions, 2) }}</td>
                    <td>{{ number_format($deductions, 2) }}</td>
                    <td>{{ number_format((float) $item->net_salary, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="13">لا توجد بنود مرتبات في هذا الكشف.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th>الإجمالي</th>
                <th>{{ number_format($summary['base_total'], 2) }}</th>
                <th>{{ number_format($summary['bonus_total'], 2) }}</th>
                <th>{{ number_format($summary['additions_total'], 2) }}</th>
                <th>{{ number_format($summary['gross_total'], 2) }}</th>
                <th>{{ number_format($summary['advances_total'], 2) }}</th>
                <th>{{ number_format((float) $items->sum('advance_carry_in'), 2) }}</th>
                <th>{{ number_format((float) $items->sum('advance_carry_out'), 2) }}</th>
                <th>{{ number_format((float) $items->sum('cafeteria_deduction'), 2) }}</th>
                <th>{{ number_format((float) $items->sum('absence_deduction'), 2) }}</th>
                <th>{{ number_format((float) $items->sum('other_deductions'), 2) }}</th>
                <th>{{ number_format($summary['deductions_total'], 2) }}</th>
                <th>{{ number_format($summary['net_total'], 2) }}</th>
            </tr>
        </tfoot>
    </table>
</body>
</html>
