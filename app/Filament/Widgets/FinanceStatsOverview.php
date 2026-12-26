<?php

namespace App\Filament\Widgets;

use App\Enums\ExpenseCategory;
use App\Enums\PayrollStatus;
use App\Models\Expense;
use App\Models\Revenue;
use App\Services\PayrollService;
use App\Services\SubscriptionRevenueService;
use App\Support\Months;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $year = now()->year;
        $month = now()->month;
        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        $subscriptionIncome = app(SubscriptionRevenueService::class)->totalForMonth($year, $month);

        $otherIncome = (float) Revenue::query()
            ->whereBetween('revenue_date', [$start, $end])
            ->sum('amount');

        $income = $subscriptionIncome + $otherIncome;

        $expenses = (float) Expense::query()
            ->forTargetMonth($year, $month)
            ->sum('amount');

        $salaryExpenses = (float) Expense::query()
            ->forTargetMonth($year, $month)
            ->where('category', ExpenseCategory::Salaries->value)
            ->sum('amount');

        $operatingExpenses = $expenses - $salaryExpenses;
        $net = $income - $expenses;

        $payrollSummary = app(PayrollService::class)->monthSummary($year, $month);
        $payrollStatus = $payrollSummary['exists']
            ? $payrollSummary['status'].' - '.$payrollSummary['items_count'].' موظف'
            : $payrollSummary['status'];
        $payrollStatusValue = PayrollStatus::tryFrom((string) $payrollSummary['status_value']);

        $payrollColor = match ($payrollStatusValue) {
            PayrollStatus::Approved => 'success',
            PayrollStatus::Draft => 'warning',
            default => 'gray',
        };

        return [
            Stat::make('إيرادات الشهر', $this->money($income))
                ->description('اشتراكات '.$this->money($subscriptionIncome).' + إيرادات أخرى '.$this->money($otherIncome))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('مصروفات الشهر', $this->money($expenses))
                ->description('رواتب '.$this->money($salaryExpenses).' + تشغيل '.$this->money($operatingExpenses))
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
            Stat::make('صافي الشهر', $this->money($net))
                ->description('الإيرادات - المصروفات')
                ->descriptionIcon($net >= 0 ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                ->color($net >= 0 ? 'success' : 'danger'),
            Stat::make('إجمالي رواتب '.Months::options()[$month], $this->money($payrollSummary['gross_total']))
                ->description($payrollStatus)
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($payrollColor),
            Stat::make('السلف المخصومة من الرواتب', $this->money($payrollSummary['advances_total']))
                ->description('تُخصم تلقائياً من مصروفات سلف وعهد')
                ->descriptionIcon('heroicon-m-arrow-uturn-left')
                ->color($payrollSummary['advances_total'] > 0 ? 'warning' : 'gray'),
            Stat::make('صافي رواتب '.Months::options()[$month], $this->money($payrollSummary['net_total']))
                ->description('بعد السلف والخصومات')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }

    private function money(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2).' ج.م';
    }
}
