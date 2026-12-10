<section class="card">
    <div class="section-head">
        <h2>ملخص الرواتب</h2>
        <p class="muted">{{ $monthLabel }} {{ $year }}</p>
    </div>

    @if ($payroll['exists'])
        <div class="stats-grid">
            <div class="stat">
                <span class="stat-label">إجمالي الصافي</span>
                <strong class="stat-value">{{ number_format($payroll['net_total'], 2) }} ج.م</strong>
                <span class="stat-note">{{ $payroll['items_count'] }} موظف</span>
            </div>
            <div class="stat">
                <span class="stat-label">الحالة</span>
                <strong class="stat-value">{{ $payroll['status'] }}</strong>
                <span class="stat-note">{{ $payroll['status_value'] === 'approved' ? 'تم الاعتماد' : 'بانتظار الاعتماد' }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">الأساسي</span>
                <strong class="stat-value">{{ number_format($payroll['base_total'], 2) }} ج.م</strong>
                <span class="stat-note">بدلات {{ number_format($payroll['bonus_total'] + $payroll['additions_total'], 2) }} ج.م</span>
            </div>
            <div class="stat">
                <span class="stat-label">الخصومات</span>
                <strong class="stat-value danger">{{ number_format($payroll['deductions_total'], 2) }} ج.م</strong>
            </div>
        </div>
    @else
        <p class="muted">لا يوجد كشف رواتب لهذا الشهر.</p>
    @endif
</section>
