<section class="card">
    <div class="section-head">
        <h2>ملخص {{ $monthLabel }} {{ $year }}</h2>
        <p class="muted">الأرقام المالية للشهر المحدد. تُحتسب اشتراكات اللاعبين النشطين فقط.</p>
    </div>

    <div class="stats-grid">
        <div class="stat">
            <span class="stat-label">الإيرادات</span>
            <strong class="stat-value success">{{ number_format($summary['income'], 2) }} ج.م</strong>
            <span class="stat-note">اشتراكات {{ number_format($summary['subscriptionIncome'], 2) }} + أخرى {{ number_format($summary['otherIncome'], 2) }}</span>
        </div>
        <div class="stat">
            <span class="stat-label">المصروفات</span>
            <strong class="stat-value danger">{{ number_format($summary['expenses'], 2) }} ج.م</strong>
            <span class="stat-note">رواتب {{ number_format($summary['salaryExpenses'], 2) }} + تشغيل {{ number_format($summary['operatingExpenses'], 2) }}</span>
        </div>
        <div class="stat">
            <span class="stat-label">صافي الشهر</span>
            <strong class="stat-value {{ $summary['net'] >= 0 ? 'success' : 'danger' }}">{{ number_format($summary['net'], 2) }} ج.م</strong>
            <span class="stat-note">الإيرادات - المصروفات</span>
        </div>
        <div class="stat">
            <span class="stat-label">اشتراكات الشهر</span>
            <strong class="stat-value">{{ $summary['subscriptionCount'] }}</strong>
            <span class="stat-note">متوقع {{ number_format($summary['required'], 2) }} • محصّل {{ number_format($summary['collected'], 2) }}</span>
            <span class="stat-note">كاش {{ number_format($summary['subscriptionCash'], 2) }} • إنستاباي {{ number_format($summary['subscriptionInstapay'], 2) }}</span>
        </div>
    </div>

    <p class="muted" style="margin-bottom: 0;">اللاعبون النشطون: {{ $summary['activePlayers'] }} • الموظفون النشطون: {{ $summary['activeStaff'] }}</p>
</section>
