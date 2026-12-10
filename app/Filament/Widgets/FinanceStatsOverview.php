<?php

namespace App\Filament\Widgets;

use App\Enums\ExpenseCategory;
use App\Enums\PayrollStatus;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Revenue;
use App\Models\SubscriptionPayment;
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

        $subscriptionIncome = (float) SubscriptionPayment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $otherIncome = (float) Revenue::query()
            ->whereBetween('revenue_date', [$start, $end])
            ->sum('amount');

        $income = $subscriptionIncome + $otherIncome;

        $expenses = (float) Expense::query()
            ->whereBetween('expense_date', [$start, $end])
            ->sum('amount');

        $salaryExpenses = (float) Expense::query()
            ->whereBetween('expense_date', [$start, $end])
            ->where('category', ExpenseCategory::Salaries->value)
            ->sum('amount');

        $operatingExpenses = $expenses - $salaryExpenses;
        $net = $income - $expenses;

        $payroll = Payroll::query()
            ->withSum('items', 'net_salary')
            ->withCount('items')
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        $payrollTotal = (float) ($payroll?->items_sum_net_salary ?? 0);
        $payrollStatus = $payroll?->status?->getLabel() ?? 'لا يوجد كشف';

        $payrollColor = match ($payroll?->status) {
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
            Stat::make('رواتب '.Months::options()[$month], $this->money($payrollTotal))
                ->description($payroll ? $payrollStatus.' - '.$payroll->items_count.' موظف' : $payrollStatus)
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($payrollColor),
        ];
    }

    private function money(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2).' ج.م';
    }
}
