<section class="card">
    <div class="section-head">
        <h2>الجدول السنوي {{ $year }}</h2>
        <p class="muted">ملخص شهري للإيرادات والمصروفات والاشتراكات.</p>
    </div>

    <div class="table-wrap">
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
                @foreach ($yearly['rows'] as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ number_format($row['income'], 2) }}</td>
                        <td>{{ number_format($row['expenses'], 2) }}</td>
                        <td class="{{ $row['net'] >= 0 ? 'success' : 'danger' }}">{{ number_format($row['net'], 2) }}</td>
                        <td>{{ number_format($row['required'], 2) }}</td>
                        <td>{{ number_format($row['collected'], 2) }}</td>
                        <td class="{{ $row['arrears'] > 0 ? 'danger' : '' }}">{{ number_format($row['arrears'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>الإجمالي</th>
                    <th>{{ number_format($yearly['totals']['income'], 2) }}</th>
                    <th>{{ number_format($yearly['totals']['expenses'], 2) }}</th>
                    <th class="{{ $yearly['totals']['net'] >= 0 ? 'success' : 'danger' }}">{{ number_format($yearly['totals']['net'], 2) }}</th>
                    <th>{{ number_format($yearly['totals']['required'], 2) }}</th>
                    <th>{{ number_format($yearly['totals']['collected'], 2) }}</th>
                    <th>{{ number_format($yearly['totals']['arrears'], 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    <p class="muted" style="margin-bottom: 0;">جميع القيم بالجنيه المصري.</p>
</section>
