<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\Revenue;
use App\Models\SubscriptionPayment;
use App\Support\Months;
use Filament\Widgets\ChartWidget;

class IncomeExpenseChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected static ?string $heading = 'الإيرادات والمصروفات شهرياً';

    protected static ?string $description = 'مقارنة شهرية للسنة الحالية';

    protected static ?string $maxHeight = '220px';

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $year = now()->year;
        $start = $year.'-01-01';
        $end = $year.'-12-31 23:59:59';

        $income = array_fill(1, 12, 0.0);
        $expenses = array_fill(1, 12, 0.0);

        SubscriptionPayment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'amount'])
            ->each(function (SubscriptionPayment $payment) use (&$income): void {
                $income[$payment->paid_at->month] += (float) $payment->amount;
            });

        Revenue::query()
            ->whereBetween('revenue_date', [$start, $end])
            ->get(['revenue_date', 'amount'])
            ->each(function (Revenue $revenue) use (&$income): void {
                $income[$revenue->revenue_date->month] += (float) $revenue->amount;
            });

        Expense::query()
            ->whereBetween('expense_date', [$start, $end])
            ->get(['expense_date', 'amount'])
            ->each(function (Expense $expense) use (&$expenses): void {
                $expenses[$expense->expense_date->month] += (float) $expense->amount;
            });

        return [
            'datasets' => [
                [
                    'label' => 'الإيرادات',
                    'data' => array_values($income),
                    'borderColor' => 'var(--uga-success)',
                    'backgroundColor' => 'var(--uga-success-soft)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'المصروفات',
                    'data' => array_values($expenses),
                    'borderColor' => 'var(--uga-danger)',
                    'backgroundColor' => 'var(--uga-danger-soft)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => array_values(Months::options()),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                ],
            ],
        ];
    }
}
