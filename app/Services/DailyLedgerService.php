<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\Revenue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DailyLedgerService
{
    public function __construct(private SubscriptionRevenueService $subscriptionRevenue) {}

    public function forMonth(int $year, int $month): Collection
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $subscriptionIncome = $this->subscriptionRevenue->forMonth($year, $month);
        $beforeMethods = $subscriptionIncome['methods']['before'];
        $afterMethods = $subscriptionIncome['methods']['after'];

        $revenueIncome = Revenue::query()
            ->whereBetween('revenue_date', [$start->toDateString(), $end->toDateString()])
            ->get(['revenue_date', 'type', 'amount'])
            ->groupBy(fn (Revenue $revenue) => $revenue->revenue_date->toDateString())
            ->map(fn (Collection $revenues) => [
                'private' => (float) $revenues->filter(fn (Revenue $revenue) => $revenue->type === RevenueType::Private)->sum('amount'),
                'cafeteria' => (float) $revenues->filter(fn (Revenue $revenue) => $revenue->type === RevenueType::Cafeteria)->sum('amount'),
                'other' => (float) $revenues->filter(fn (Revenue $revenue) => $revenue->type === RevenueType::Other)->sum('amount'),
            ])
            ->all();

        $expensesBefore = 0.0;
        $expensesAfter = 0.0;
        $expenses = [];

        Expense::query()
            ->forTargetMonth($year, $month)
            ->get(['expense_date', 'amount'])
            ->each(function (Expense $expense) use ($start, $end, &$expensesBefore, &$expensesAfter, &$expenses): void {
                $amount = (float) $expense->amount;

                if ($expense->expense_date->lt($start)) {
                    $expensesBefore += $amount;

                    return;
                }

                if ($expense->expense_date->gt($end)) {
                    $expensesAfter += $amount;

                    return;
                }

                $date = $expense->expense_date->toDateString();
                $expenses[$date] = ($expenses[$date] ?? 0.0) + $amount;
            });

        $rows = collect();

        if ($subscriptionIncome['before'] > 0 || $expensesBefore > 0) {
            $rows->push($this->periodRow(
                'before',
                $subscriptionIncome['before'],
                $beforeMethods['cash'] ?? 0.0,
                $beforeMethods['instapay'] ?? 0.0,
                $expensesBefore,
                'اشتراكات محصلة قبل بداية الشهر',
                'مصروفات مسجلة قبل بداية الشهر',
                'اشتراكات ومصروفات قبل بداية الشهر',
            ));
        }

        foreach (range(1, $start->daysInMonth) as $day) {
            $date = $start->copy()->day($day)->toDateString();
            $dailyRevenue = $revenueIncome[$date] ?? [];

            $subscriptionIncomeForDay = (float) ($subscriptionIncome['byDate'][$date] ?? 0);
            $subscriptionMethods = $subscriptionIncome['methods']['byDate'][$date] ?? [];
            $subscriptionCashForDay = (float) ($subscriptionMethods['cash'] ?? 0);
            $subscriptionInstapayForDay = (float) ($subscriptionMethods['instapay'] ?? 0);
            $privateIncome = (float) ($dailyRevenue['private'] ?? 0);
            $cafeteriaIncome = (float) ($dailyRevenue['cafeteria'] ?? 0);
            $otherIncome = (float) ($dailyRevenue['other'] ?? 0);
            $income = $subscriptionIncomeForDay + $privateIncome + $cafeteriaIncome + $otherIncome;

            $expense = (float) ($expenses[$date] ?? 0);

            $rows->push([
                'type' => 'day',
                'label' => null,
                'day' => $day,
                'date' => $date,
                'subscription_income' => $subscriptionIncomeForDay,
                'subscription_cash' => $subscriptionCashForDay,
                'subscription_instapay' => $subscriptionInstapayForDay,
                'private_income' => $privateIncome,
                'cafeteria_income' => $cafeteriaIncome,
                'other_income' => $otherIncome,
                'income' => $income,
                'expenses' => $expense,
                'net' => $income - $expense,
            ]);
        }

        if ($subscriptionIncome['after'] > 0 || $expensesAfter > 0) {
            $rows->push($this->periodRow(
                'after',
                $subscriptionIncome['after'],
                $afterMethods['cash'] ?? 0.0,
                $afterMethods['instapay'] ?? 0.0,
                $expensesAfter,
                'متأخرات محصلة بعد نهاية الشهر',
                'مصروفات مسجلة بعد نهاية الشهر',
                'اشتراكات ومصروفات بعد نهاية الشهر',
            ));
        }

        return $rows;
    }

    public function breakdown(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $subscriptionIncome = $this->subscriptionRevenue->forMonth($year, $month);

        $revenueTotals = Revenue::query()
            ->whereBetween('revenue_date', [$start->toDateString(), $end->toDateString()])
            ->get(['type', 'amount'])
            ->groupBy(fn (Revenue $revenue) => $revenue->type->value)
            ->map(fn (Collection $revenues) => (float) $revenues->sum('amount'));

        $incomeRows = [
            [
                'key' => 'subscriptions_cash',
                'label' => 'اشتراكات - كاش',
                'amount' => (float) ($subscriptionIncome['methods']['total']['cash'] ?? 0),
            ],
            [
                'key' => 'subscriptions_instapay',
                'label' => 'اشتراكات - إنستاباي',
                'amount' => (float) ($subscriptionIncome['methods']['total']['instapay'] ?? 0),
            ],
            [
                'key' => 'private',
                'label' => 'حصص فردية (برايفيت)',
                'amount' => (float) $revenueTotals->get(RevenueType::Private->value, 0.0),
            ],
            [
                'key' => 'cafeteria',
                'label' => 'مبيعات الكافتيريا',
                'amount' => (float) $revenueTotals->get(RevenueType::Cafeteria->value, 0.0),
            ],
        ];

        $otherIncome = (float) $revenueTotals->get(RevenueType::Other->value, 0.0);

        if ($otherIncome > 0) {
            $incomeRows[] = [
                'key' => 'other',
                'label' => 'أخرى',
                'amount' => $otherIncome,
            ];
        }

        $expenseTotals = Expense::query()
            ->forTargetMonth($year, $month)
            ->get(['category', 'amount'])
            ->groupBy(fn (Expense $expense) => $expense->category->value)
            ->map(fn (Collection $expenses) => (float) $expenses->sum('amount'));

        $expenseRows = [
            [
                'key' => ExpenseCategory::AcademyOps->value,
                'label' => ExpenseCategory::AcademyOps->getLabel(),
                'amount' => (float) $expenseTotals->get(ExpenseCategory::AcademyOps->value, 0.0),
            ],
            [
                'key' => ExpenseCategory::Cafeteria->value,
                'label' => ExpenseCategory::Cafeteria->getLabel(),
                'amount' => (float) $expenseTotals->get(ExpenseCategory::Cafeteria->value, 0.0),
            ],
            [
                'key' => ExpenseCategory::Utilities->value,
                'label' => 'تكاليف ثابتة (إيجار ومياه وكهرباء)',
                'amount' => (float) $expenseTotals->get(ExpenseCategory::Utilities->value, 0.0),
            ],
            [
                'key' => ExpenseCategory::Salaries->value,
                'label' => ExpenseCategory::Salaries->getLabel(),
                'amount' => (float) $expenseTotals->get(ExpenseCategory::Salaries->value, 0.0),
            ],
        ];

        $otherExpenses = (float) $expenseTotals->only([
            ExpenseCategory::Private->value,
            ExpenseCategory::Advances->value,
            ExpenseCategory::Other->value,
        ])->sum();

        if ($otherExpenses > 0) {
            $expenseRows[] = [
                'key' => 'other',
                'label' => 'أخرى (برايفيت، سلف)',
                'amount' => $otherExpenses,
            ];
        }

        return [
            'income' => $incomeRows,
            'expenses' => $expenseRows,
        ];
    }

    private function periodRow(
        string $type,
        float $income,
        float $subscriptionCash,
        float $subscriptionInstapay,
        float $expenses,
        string $incomeLabel,
        string $expenseLabel,
        string $bothLabel,
    ): array {
        $label = match (true) {
            $income > 0 && $expenses > 0 => $bothLabel,
            $income > 0 => $incomeLabel,
            default => $expenseLabel,
        };

        return [
            'type' => $type,
            'label' => $label,
            'day' => null,
            'date' => null,
            'subscription_income' => $income,
            'subscription_cash' => $subscriptionCash,
            'subscription_instapay' => $subscriptionInstapay,
            'private_income' => 0.0,
            'cafeteria_income' => 0.0,
            'other_income' => 0.0,
            'income' => $income,
            'expenses' => $expenses,
            'net' => $income - $expenses,
        ];
    }
}
