<section class="card">
    <div class="section-head">
        <h2>هيكل المصروفات ونسبة الرواتب</h2>
        <p class="muted">{{ $monthLabel }} {{ $year }} • نسبة الرواتب {{ number_format($structure['salaryPercent'], 1) }}%</p>
    </div>

    @if (count($structure['items']) > 0)
        <div class="source-list">
            @foreach ($structure['items'] as $item)
                <div class="source-row">
                    <div class="source-head">
                        <span>{{ $item['label'] }}</span>
                        <strong>{{ number_format($item['amount'], 2) }} ج.م</strong>
                    </div>
                    <div class="progress"><span style="width: {{ min(100, $item['percent']) }}%"></span></div>
                    <span class="muted">{{ number_format($item['percent'], 1) }}%</span>
                </div>
            @endforeach
        </div>

        <p class="muted" style="margin-bottom: 0;">إجمالي المصروفات {{ number_format($structure['total'], 2) }} ج.م</p>
    @else
        <p class="muted">لا توجد مصروفات مسجلة لهذا الشهر.</p>
    @endif
</section>
