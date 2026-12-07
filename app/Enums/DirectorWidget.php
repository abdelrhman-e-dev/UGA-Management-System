<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DirectorWidget: string implements HasLabel
{
    case CurrentMonth = 'current_month';
    case MonthComparison = 'month_comparison';
    case IncomeExpenseChart = 'income_expense_chart';
    case IncomeSources = 'income_sources';
    case ExpenseStructure = 'expense_structure';
    case ArrearsCollection = 'arrears_collection';
    case PayrollSummary = 'payroll_summary';
    case YearlyTable = 'yearly_table';

    public function getLabel(): string
    {
        return match ($this) {
            self::CurrentMonth => 'ملخص الشهر الحالي',
            self::MonthComparison => 'مقارنة الشهرين',
            self::IncomeExpenseChart => 'حركة الإيرادات والمصروفات (12 شهراً)',
            self::IncomeSources => 'مصادر الإيرادات',
            self::ExpenseStructure => 'هيكل المصروفات ونسبة الرواتب',
            self::ArrearsCollection => 'المتأخرات ونسبة التحصيل',
            self::PayrollSummary => 'ملخص الرواتب',
            self::YearlyTable => 'الجدول السنوي',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $widget) => [$widget->value => $widget->getLabel()])
            ->all();
    }
}
