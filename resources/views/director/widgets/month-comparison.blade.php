<section class="card">
    <div class="section-head">
        <h2>مقارنة الشهرين</h2>
        <p class="muted">{{ $monthLabel }} {{ $year }} مقابل {{ $compareMonthLabel }} {{ $compareYear }}</p>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>البند</th>
                    <th>{{ $monthLabel }} {{ $year }}</th>
                    <th>{{ $compareMonthLabel }} {{ $compareYear }}</th>
                    <th>الفرق</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    'income' => 'الإيرادات',
                    'expenses' => 'المصروفات',
                    'net' => 'الصافي',
                    'collected' => 'المحصّل',
                    'arrears' => 'المتأخرات',
                ] as $key => $label)
                    @php
                        $delta = $comparison['delta'][$key];
                        $good = match ($key) {
                            'expenses', 'arrears' => $delta <= 0,
                            default => $delta >= 0,
                        };
                    @endphp
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ number_format($comparison['current'][$key], 2) }} ج.م</td>
                        <td>{{ number_format($comparison['compare'][$key], 2) }} ج.م</td>
                        <td class="{{ $good ? 'success' : 'danger' }}">{{ number_format($delta, 2) }} ج.م</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
