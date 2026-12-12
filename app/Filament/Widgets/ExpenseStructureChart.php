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
                ExpenseCategory::AcademyOps => 'var(--uga-warning)',
                ExpenseCategory::Cafeteria => 'var(--uga-success)',
                ExpenseCategory::Salaries => 'var(--uga-danger)',
                ExpenseCategory::Utilities => 'var(--uga-accent)',
                ExpenseCategory::Private => 'var(--uga-primary)',
                ExpenseCategory::Advances => 'var(--uga-chart-2)',
                ExpenseCategory::Other => 'var(--uga-muted)',
            };
        }

        if ($data === []) {
            $labels = ['لا توجد مصروفات'];
            $data = [1];
            $colors = ['var(--uga-chart-empty)'];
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
