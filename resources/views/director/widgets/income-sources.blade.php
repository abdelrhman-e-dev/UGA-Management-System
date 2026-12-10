<section class="card">
    <div class="section-head">
        <h2>مصادر الإيرادات</h2>
        <p class="muted">{{ $monthLabel }} {{ $year }} • الإجمالي {{ number_format($total, 2) }} ج.م</p>
    </div>

    @if (count($sources) > 0)
        <div class="source-list">
            @foreach ($sources as $source)
                <div class="source-row">
                    <div class="source-head">
                        <span>{{ $source['label'] }}</span>
                        <strong>{{ number_format($source['amount'], 2) }} ج.م</strong>
                    </div>
                    <div class="progress"><span style="width: {{ min(100, $source['percent']) }}%"></span></div>
                    <span class="muted">{{ number_format($source['percent'], 1) }}%</span>
                </div>
            @endforeach
        </div>
    @else
        <p class="muted">لا توجد إيرادات مسجلة لهذا الشهر.</p>
    @endif
</section>
