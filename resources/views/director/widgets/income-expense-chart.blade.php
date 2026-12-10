@php
    $max = max(1, collect($chart)->max(fn ($row) => max($row['income'], $row['expenses'])));
@endphp

<section class="card">
    <div class="section-head">
        <h2>حركة الإيرادات والمصروفات ({{ $year }})</h2>
        <p class="muted">إجمالي الإيرادات والمصروفات لكل شهر.</p>
    </div>

    <div class="legend">
        <span class="dot income"></span><span>إيرادات</span>
        <span class="dot expense"></span><span>مصروفات</span>
    </div>

    <div class="chart-scroll">
        <div class="chart">
            @foreach ($chart as $row)
                <div class="chart-month">
                    <div class="bars">
                        <div class="bar income" style="height: {{ $row['income'] > 0 ? max(2, $row['income'] / $max * 100) : 0 }}%" title="إيرادات {{ number_format($row['income'], 2) }} ج.م"></div>
                        <div class="bar expense" style="height: {{ $row['expenses'] > 0 ? max(2, $row['expenses'] / $max * 100) : 0 }}%" title="مصروفات {{ number_format($row['expenses'], 2) }} ج.م"></div>
                    </div>
                    <span class="chart-label">{{ $row['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <p class="muted" style="margin-bottom: 0;">مرّر المؤشر فوق الأعمدة لعرض القيم.</p>
</section>
