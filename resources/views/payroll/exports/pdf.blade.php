<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>كشف مرتبات {{ $monthLabel }} {{ $payroll->year }}</title>
    <style>
        body {
            font-family: xbriyaz, sans-serif;
            font-size: 9pt;
            color: #111827;
        }

        h1 {
            font-size: 16pt;
            margin: 0 0 3px;
        }

        .meta {
            color: #475569;
            margin: 0 0 8px;
            font-size: 9pt;
        }

        table.summary {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 10px;
        }

        table.summary td {
            width: 25%;
            padding: 7px 8px;
            border: 1px solid #64748b;
            background: #f8fafc;
            text-align: center;
            vertical-align: top;
        }

        .summary-label {
            color: #475569;
            font-size: 8.5pt;
            font-weight: bold;
        }

        .summary-value {
            color: #0f172a;
            font-size: 15pt;
            font-weight: bold;
            margin-top: 2px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        table.items thead {
            display: table-header-group;
        }

        table.items th,
        table.items td {
            padding: 4px 5px;
            border: 1px solid #cbd5e1;
            text-align: right;
            vertical-align: middle;
            font-size: 8.5pt;
        }

        table.items th {
            background: #e2e8f0;
            font-weight: bold;
        }

        table.items tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        table.items tfoot th,
        table.items tfoot td {
            background: #dbeafe;
            font-weight: bold;
        }

        table.items tr {
            page-break-inside: avoid;
        }

        .nowrap {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <h1>كشف مرتبات {{ $monthLabel }} {{ $payroll->year }}</h1>
    <p class="meta">
        الحالة: {{ $payroll->status->getLabel() }}
        — جميع المبالغ بالجنيه المصري
    </p>
    <table class="summary">
        <tr>
            <td>
                <div class="summary-label">عدد الموظفين</div>
                <div class="summary-value">{{ $summary['items_count'] }}</div>
            </td>
            <td>
                <div class="summary-label">إجمالي المستحقات</div>
                <div class="summary-value">{{ number_format($summary['gross_total'], 2) }}</div>
            </td>
            <td>
                <div class="summary-label">السلف المخصومة</div>
                <div class="summary-value">{{ number_format($summary['advances_total'], 2) }}</div>
            </td>
            <td>
                <div class="summary-label">صافي الرواتب</div>
                <div class="summary-value">{{ number_format($summary['net_total'], 2) }}</div>
            </td>
        </tr>
    </table>
    <table class="items">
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
                    <td class="nowrap">{{ number_format((float) $item->base_salary, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->bonus, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->other_additions, 2) }}</td>
                    <td class="nowrap">{{ number_format($gross, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->advances, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->advance_carry_in, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->advance_carry_out, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->cafeteria_deduction, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->absence_deduction, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->other_deductions, 2) }}</td>
                    <td class="nowrap">{{ number_format($deductions, 2) }}</td>
                    <td class="nowrap">{{ number_format((float) $item->net_salary, 2) }}</td>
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
