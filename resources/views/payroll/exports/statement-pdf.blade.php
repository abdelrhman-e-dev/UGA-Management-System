<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>كشف مرتبات {{ $statement['staff']->name }}</title>
    <style>
        body { font-family: xbriyaz, sans-serif; font-size: 9px; color: #111827; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #4b5563; margin: 0 0 8px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: right; }
        th { background: #f3f4f6; font-weight: bold; }
        tfoot th, tfoot td { background: #e2e8f0; font-weight: bold; }
        .approved { color: #047857; font-weight: bold; }
        .draft { color: #b45309; font-weight: bold; }
    </style>
</head>
<body>
    <h1>كشف مرتبات الموظف: {{ $statement['staff']->name }}</h1>
    <p class="meta">
        الفترة من {{ $statement['from_label'] }} إلى {{ $statement['to_label'] }}
        — عدد الكشوف: {{ $statement['totals']['items_count'] }}
        — إجمالي المستحقات: {{ number_format($statement['totals']['gross_total'], 2) }} ج.م
        — السلف المخصومة: {{ number_format($statement['totals']['advances_total'], 2) }} ج.م
        — صافي المرتبات: {{ number_format($statement['totals']['net_total'], 2) }} ج.م
    </p>
    <table>
        <thead>
            <tr>
                <th>الفترة</th>
                <th>الحالة</th>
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
            @forelse ($statement['rows'] as $item)
                <tr>
                    <td>{{ $item['period_label'] }}</td>
                    <td class="{{ $item['status'] === 'approved' ? 'approved' : 'draft' }}">{{ $item['status_label'] }}</td>
                    <td>{{ number_format($item['base_salary'], 2) }}</td>
                    <td>{{ number_format($item['bonus'], 2) }}</td>
                    <td>{{ number_format($item['other_additions'], 2) }}</td>
                    <td>{{ number_format($item['gross_salary'], 2) }}</td>
                    <td>{{ number_format($item['advances'], 2) }}</td>
                    <td>{{ number_format($item['advance_carry_in'], 2) }}</td>
                    <td>{{ number_format($item['advance_carry_out'], 2) }}</td>
                    <td>{{ number_format($item['cafeteria_deduction'], 2) }}</td>
                    <td>{{ number_format($item['absence_deduction'], 2) }}</td>
                    <td>{{ number_format($item['other_deductions'], 2) }}</td>
                    <td>{{ number_format($item['deductions_total'], 2) }}</td>
                    <td>{{ number_format($item['net_salary'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="14">لا توجد كشوف مرتبات لهذا الموظف في الفترة المحددة.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">الإجمالي</th>
                <th>{{ number_format($statement['totals']['base_total'], 2) }}</th>
                <th>{{ number_format($statement['totals']['bonus_total'], 2) }}</th>
                <th>{{ number_format($statement['totals']['additions_total'], 2) }}</th>
                <th>{{ number_format($statement['totals']['gross_total'], 2) }}</th>
                <th>{{ number_format($statement['totals']['advances_total'], 2) }}</th>
                <th colspan="5">—</th>
                <th>{{ number_format($statement['totals']['deductions_total'], 2) }}</th>
                <th>{{ number_format($statement['totals']['net_total'], 2) }}</th>
            </tr>
        </tfoot>
    </table>
</body>
</html>
