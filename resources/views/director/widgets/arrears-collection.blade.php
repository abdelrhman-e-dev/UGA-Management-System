<section class="card">
    <div class="section-head">
        <h2>المتأخرات ونسبة التحصيل</h2>
        <p class="muted">{{ $monthLabel }} {{ $year }} • {{ $arrears['subscriptionCount'] }} اشتراك • اللاعبون النشطون فقط</p>
    </div>

    <div class="stats-grid">
        <div class="stat">
            <span class="stat-label">المطلوب</span>
            <strong class="stat-value">{{ number_format($arrears['required'], 2) }} ج.م</strong>
        </div>
        <div class="stat">
            <span class="stat-label">المحصّل</span>
            <strong class="stat-value success">{{ number_format($arrears['collected'], 2) }} ج.م</strong>
            <span class="stat-note">كاش {{ number_format($arrears['cashCollected'], 2) }} • إنستاباي {{ number_format($arrears['instapayCollected'], 2) }}</span>
        </div>
        <div class="stat">
            <span class="stat-label">الخصومات</span>
            <strong class="stat-value">{{ number_format($arrears['discount'], 2) }} ج.م</strong>
        </div>
        <div class="stat">
            <span class="stat-label">المتأخرات</span>
            <strong class="stat-value danger">{{ number_format($arrears['arrears'], 2) }} ج.م</strong>
        </div>
    </div>

    <div class="progress large"><span style="width: {{ min(100, $arrears['collectionRate']) }}%"></span></div>
    <p class="muted" style="margin-bottom: 0;">نسبة التحصيل {{ number_format($arrears['collectionRate'], 1) }}% • {{ $arrears['unpaidCount'] }} اشتراك متأخر</p>
</section>
