<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700" rel="stylesheet">
    <style>
        :root {
            --ink: #0f172a;
            --muted: #475569;
            --line: #cbd5e1;
            --soft: #f8fafc;
            --page: #eef2f7;
            --primary: #1d4ed8;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--page);
            color: var(--ink);
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            line-height: 1.7;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        button,
        input {
            font: inherit;
        }

        .page {
            max-width: 1440px;
            margin: 0 auto;
            padding: 24px;
        }

        .controls {
            margin-bottom: 24px;
            padding: 20px;
            background: #ffffff;
            border: 1px solid #dbe3ee;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }

        .controls-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .controls-title {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }

        .controls-description {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 13px;
        }

        .field-tools {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .link-button {
            padding: 6px 12px;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            background: #eff6ff;
            color: #1e40af;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }

        .link-button:hover {
            background: #dbeafe;
        }

        .field-groups {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
        }

        .field-group {
            margin: 0;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #fbfdff;
        }

        .field-group legend {
            padding: 0 6px;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
        }

        .field-options {
            display: grid;
            gap: 6px;
        }

        .field-option {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #1e293b;
            cursor: pointer;
            font-size: 13px;
        }

        .field-option input {
            width: 16px;
            height: 16px;
            accent-color: var(--primary);
            flex: none;
        }

        .field-option.is-locked {
            color: #64748b;
            cursor: default;
        }

        .controls-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
        }

        .hint {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 130px;
            padding: 10px 18px;
            border-radius: 10px;
            border: 1px solid transparent;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
        }

        .btn-secondary {
            border-color: #cbd5e1;
            background: #ffffff;
            color: #334155;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
        }

        .btn-primary {
            background: var(--primary);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #1e40af;
        }

        .print-sheet {
            padding: 28px;
            background: #ffffff;
            border: 1px solid #dbe3ee;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
        }

        .sheet-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 14px;
            border-bottom: 2px solid var(--ink);
        }

        .sheet-title {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            line-height: 1.4;
        }

        .sheet-subtitle {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 14px;
            font-weight: 500;
        }

        .sheet-meta {
            display: grid;
            justify-items: end;
            gap: 6px;
            color: var(--muted);
            font-size: 12px;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
        }

        .status-approved {
            border-color: #86efac;
            background: #dcfce7;
            color: #166534;
        }

        .status-draft {
            border-color: #fcd34d;
            background: #fef3c7;
            color: #92400e;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin: 18px 0 22px;
        }

        .summary-card {
            padding: 14px 16px;
            border: 1px solid var(--line);
            border-right: 5px solid #2563eb;
            border-radius: 10px;
            background: var(--soft);
        }

        .summary-card.is-emerald {
            border-right-color: #059669;
        }

        .summary-card.is-amber {
            border-right-color: #d97706;
        }

        .summary-card.is-blue {
            border-right-color: #2563eb;
        }

        .summary-card.is-rose {
            border-right-color: #e11d48;
        }

        .summary-label {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
        }

        .summary-value {
            margin: 2px 0 0;
            color: var(--ink);
            font-size: 30px;
            font-weight: 700;
            line-height: 1.35;
            font-variant-numeric: tabular-nums;
            unicode-bidi: plaintext;
        }

        .summary-value small {
            margin-inline-start: 4px;
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: var(--ink);
            font-size: 14px;
        }

        thead {
            display: table-header-group;
        }

        th,
        td {
            padding: 8px 9px;
            border: 1px solid #94a3b8;
            text-align: right;
            vertical-align: middle;
        }

        thead th {
            background: #e2e8f0;
            color: var(--ink);
            font-weight: 700;
            white-space: nowrap;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tbody tr:nth-child(odd) {
            background: #ffffff;
        }

        td.is-money,
        th.is-money {
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            unicode-bidi: plaintext;
        }

        td.is-number,
        th.is-number {
            text-align: center;
            font-variant-numeric: tabular-nums;
        }

        td.is-text {
            min-width: 120px;
            white-space: normal;
        }

        tfoot th {
            background: #dbeafe;
            font-weight: 700;
        }

        .empty-state {
            padding: 28px 12px;
            color: var(--muted);
            text-align: center;
            font-size: 15px;
        }

        @media (max-width: 1100px) {
            .field-groups {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 800px) {
            .page {
                padding: 12px;
            }

            .controls,
            .print-sheet {
                padding: 16px;
            }

            .field-groups {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .sheet-header {
                flex-direction: column;
            }

            .sheet-meta {
                justify-items: start;
            }
        }

        @media (max-width: 520px) {
            .field-groups,
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .sheet-title {
                font-size: 22px;
            }
        }

        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .page {
                max-width: none;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .print-sheet {
                padding: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }

            .sheet-header {
                padding-bottom: 8px;
            }

            .sheet-title {
                font-size: 18pt;
            }

            .sheet-subtitle {
                font-size: 8.5pt;
                margin-top: 1px;
            }

            .sheet-meta {
                font-size: 8pt;
                gap: 3px;
            }

            .status-badge {
                padding: 2px 10px;
                font-size: 8.5pt;
            }

            .summary-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 6px;
                margin: 8px 0 10px;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .summary-card {
                min-width: 0;
                padding: 6px 8px;
                border: 1px solid #64748b;
                border-right-width: 4px;
                border-radius: 6px;
                background: var(--soft) !important;
            }

            .summary-label {
                font-size: 8.5pt;
                line-height: 1.4;
            }

            .summary-value {
                margin-top: 0;
                font-size: 15pt;
                line-height: 1.3;
                white-space: nowrap;
            }

            .summary-value small {
                font-size: 8pt;
            }

            .table-wrapper {
                overflow: visible;
            }

            table {
                font-size: 9pt;
            }

            th,
            td {
                padding: 3px 4px;
            }

            td.is-text {
                min-width: 0;
            }

            tbody tr:nth-child(even) {
                background: #f8fafc !important;
            }

            thead th {
                background: #e2e8f0 !important;
            }

            tfoot th {
                background: #dbeafe !important;
            }

            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <form
            id="print-controls"
            class="controls no-print"
            method="GET"
            action="{{ route('admin.payrolls.print', ['payroll' => $payroll], false) }}"
        >
            <input type="hidden" name="fields_submitted" value="1">

            <div class="controls-header">
                <div>
                    <h2 class="controls-title">اختر الحقول المطلوبة للطباعة</h2>
                    <p class="controls-description">
                        حدّد الأعمدة التي تريد ظهورها في كشف المرتبات ثم اضغط «طباعة». تظهر ملخصات الكشف الرئيسية دائماً.
                    </p>
                </div>
                <div class="field-tools">
                    <button type="button" class="link-button" data-select-all>تحديد الكل</button>
                    <button type="button" class="link-button" data-select-defaults>الافتراضي</button>
                </div>
            </div>

            <div class="field-groups">
                @foreach ($fieldGroups as $groupKey => $groupLabel)
                    <fieldset class="field-group">
                        <legend>{{ $groupLabel }}</legend>
                        <div class="field-options">
                            @foreach ($fieldDefinitions as $fieldKey => $field)
                                @if ($field['group'] === $groupKey)
                                    <label class="field-option {{ $field['locked'] ? 'is-locked' : '' }}">
                                        <input
                                            type="checkbox"
                                            name="fields[]"
                                            value="{{ $fieldKey }}"
                                            @checked(in_array($fieldKey, $selectedFields, true))
                                            @disabled($field['locked'])
                                        >
                                        <span>{{ $field['label'] }}</span>
                                    </label>
                                    @if ($field['locked'])
                                        <input type="hidden" name="fields[]" value="{{ $fieldKey }}">
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>

            <div class="controls-footer">
                <p class="hint">
                    الحقول المختارة تُحفظ في رابط الصفحة، ويمكنك تحديث المعاينة قبل الطباعة.
                </p>
                <div class="actions">
                    <button type="submit" class="btn btn-secondary">تحديث العرض</button>
                    <button type="submit" name="print" value="1" class="btn btn-primary">طباعة</button>
                </div>
            </div>
        </form>

        <main class="print-sheet">
            <header class="sheet-header">
                <div>
                    <h1 class="sheet-title">{{ $title }}</h1>
                    <p class="sheet-subtitle">
                        الحالة: {{ $payroll->status->getLabel() }}
                        — جميع المبالغ بالجنيه المصري
                    </p>
                </div>
                <div class="sheet-meta">
                    <span class="status-badge status-{{ $payroll->status->value }}">
                        {{ $payroll->status->getLabel() }}
                    </span>
                    <span>تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</span>
                </div>
            </header>

            <section class="summary-grid" aria-label="ملخص كشف المرتبات">
                <article class="summary-card is-blue">
                    <p class="summary-label">عدد الموظفين</p>
                    <p class="summary-value">{{ number_format($summary['items_count']) }}</p>
                </article>
                <article class="summary-card is-emerald">
                    <p class="summary-label">إجمالي المستحقات</p>
                    <p class="summary-value">
                        {{ number_format($summary['gross_total'], 2) }}
                        <small>ج.م</small>
                    </p>
                </article>
                <article class="summary-card is-amber">
                    <p class="summary-label">السلف المخصومة</p>
                    <p class="summary-value">
                        {{ number_format($summary['advances_total'], 2) }}
                        <small>ج.م</small>
                    </p>
                </article>
                <article class="summary-card is-rose">
                    <p class="summary-label">صافي الرواتب</p>
                    <p class="summary-value">
                        {{ number_format($summary['net_total'], 2) }}
                        <small>ج.م</small>
                    </p>
                </article>
            </section>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            @foreach ($columns as $field)
                                <th>{{ $field['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                @foreach ($columns as $fieldKey => $field)
                                    @if ($field['type'] === 'money')
                                        <td class="is-money">{{ number_format((float) $row[$fieldKey], 2) }}</td>
                                    @elseif ($field['type'] === 'integer')
                                        <td class="is-number">{{ number_format((int) $row[$fieldKey]) }}</td>
                                    @else
                                        <td class="is-text">{{ $row[$fieldKey] }}</td>
                                    @endif
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($columns) }}" class="empty-state">
                                    لا توجد بنود مرتبات في هذا الكشف.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($rows) > 0)
                        <tfoot>
                            <tr>
                                @foreach ($columns as $fieldKey => $field)
                                    @if ($field['type'] === 'money')
                                        <th class="is-money">{{ number_format((float) $totals[$fieldKey], 2) }}</th>
                                    @elseif ($field['type'] === 'integer')
                                        <th class="is-number">{{ number_format((int) $totals[$fieldKey]) }}</th>
                                    @elseif ($fieldKey === 'staff_name')
                                        <th>الإجمالي</th>
                                    @else
                                        <th>—</th>
                                    @endif
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const form = document.getElementById('print-controls');
            const checkboxes = Array.from(form.querySelectorAll('input[type="checkbox"][name="fields[]"]'));
            const defaultFields = @json($defaultFields);
            const autoPrint = @json($autoPrint);

            form.querySelector('[data-select-all]').addEventListener('click', function () {
                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = true;
                });
            });

            form.querySelector('[data-select-defaults]').addEventListener('click', function () {
                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = defaultFields.includes(checkbox.value);
                });
            });

            if (autoPrint) {
                window.addEventListener('load', function () {
                    window.setTimeout(function () {
                        window.print();
                    }, 300);
                });
            }
        })();
    </script>
</body>
</html>
