<?php

namespace App\Filament\Widgets;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use Filament\Widgets\ChartWidget;

class ExpenseStructureChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected static ?string $heading = 'هيكل المصروفات';

    protected static ?string $description = 'توزيع مصروفات الشهر الحالي حسب التصنيف';

    protected static ?string $maxHeight = '180px';

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $expenses = Expense::query()
            ->whereBetween('expense_date', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $labels = [];
        $data = [];
        $colors = [];

        foreach (ExpenseCategory::cases() as $category) {
            $amount = (float) ($expenses[$category->value] ?? 0);

            if ($amount <= 0) {
                continue;
            }

            $labels[] = $category->getLabel();
            $data[] = $amount;
            $colors[] = match ($category) {
                ExpenseCategory::AcademyOps => '#f59e0b',
                ExpenseCategory::Cafeteria => '#10b981',
                ExpenseCategory::Advances => '#3b82f6',
                ExpenseCategory::Salaries => '#ef4444',
                ExpenseCategory::Other => '#8b5cf6',
            };
        }

        if ($data === []) {
            $labels = ['لا توجد مصروفات'];
            $data = [1];
            $colors = ['#e5e7eb'];
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
