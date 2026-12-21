<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\PlayerStatus;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Player;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\Subscription;
use App\Support\Months;
use Illuminate\Support\Carbon;

class DirectorReportService
{
    public function __construct(private SubscriptionRevenueService $subscriptionRevenue) {}

    private array $summaryCache = [];

    private array $chartCache = [];

    private ?array $academyCounts = null;

    public function build(int $year, int $month, int $compareYear, int $compareMonth): array
    {
        $current = $this->summary($year, $month);
        $compare = $this->summary($compareYear, $compareMonth);

        return [
            'year' => $year,
            'month' => $month,
            'compareYear' => $compareYear,
            'compareMonth' => $compareMonth,
            'monthLabel' => Months::options()[$month],
            'compareMonthLabel' => Months::options()[$compareMonth],
            'currentMonth' => $current,
            'compareMonth' => $compare,
            'monthComparison' => $this->monthComparison($current, $compare),
            'incomeExpenseChart' => $this->incomeExpenseChart($year),
            'incomeSources' => $this->incomeSources($year, $month),
            'expenseStructure' => $this->expenseStructure($year, $month),
            'arrears' => $this->arrears($year, $month),
            'payroll' => $this->payroll($year, $month),
            'yearlyTable' => $this->yearlyTable($year),
        ];
    }

    public function summary(int $year, int $month): array
    {
        $key = $year.'-'.$month;

        if (isset($this->summaryCache[$key])) {
            return $this->summaryCache[$key];
        }

        [$start, $end] = $this->monthBounds($year, $month);

        $subscriptionIncome = $this->subscriptionRevenue->totalForMonth($year, $month, activePlayersOnly: true);
        $subscriptionMethods = $this->subscriptionRevenue->totalsByMethodForMonth($year, $month, activePlayersOnly: true);

        $otherIncome = (float) Revenue::query()
            ->whereBetween('revenue_date', [$start, $end])
            ->sum('amount');

        $expenses = (float) Expense::query()
            ->forTargetMonth($year, $month)
            ->sum('amount');

        $salaryExpenses = (float) Expense::query()
            ->forTargetMonth($year, $month)
            ->where('category', ExpenseCategory::Salaries->value)
            ->sum('amount');

        $subscriptions = Subscription::query()
            ->forActivePlayers()
            ->where('year', $year)
            ->where('month', $month);

        $required = (float) (clone $subscriptions)->sum('required_amount');
        $collected = (float) (clone $subscriptions)->sum('paid_amount');
        $discount = (float) (clone $subscriptions)->sum('discount_amount');
        $arrears = (float) (clone $subscriptions)->sum('arrears_amount');

        $income = $subscriptionIncome + $otherIncome;

        return $this->summaryCache[$key] = [
            'income' => $income,
            'subscriptionIncome' => $subscriptionIncome,
            'subscriptionCash' => $subscriptionMethods[PaymentMethod::Cash->value],
            'subscriptionInstapay' => $subscriptionMethods[PaymentMethod::InstaPay->value],
            'otherIncome' => $otherIncome,
            'expenses' => $expenses,
            'salaryExpenses' => $salaryExpenses,
            'operatingExpenses' => $expenses - $salaryExpenses,
            'net' => $income - $expenses,
            'subscriptionCount' => (clone $subscriptions)->count(),
            'required' => $required,
            'collected' => $collected,
            'discount' => $discount,
            'arrears' => $arrears,
            'collectionRate' => $this->percentage($collected + $discount, $required),
            ...$this->academyCounts(),
        ];
    }

    public function monthComparison(array $current, array $compare): array
    {
        return [
            'current' => $current,
            'compare' => $compare,
            'delta' => [
                'income' => $current['income'] - $compare['income'],
                'expenses' => $current['expenses'] - $compare['expenses'],
                'net' => $current['net'] - $compare['net'],
                'collected' => $current['collected'] - $compare['collected'],
                'arrears' => $current['arrears'] - $compare['arrears'],
            ],
        ];
    }

    public function incomeExpenseChart(int $year): array
    {
        if (isset($this->chartCache[$year])) {
            return $this->chartCache[$year];
        }

        $start = $year.'-01-01';
        $end = $year.'-12-31 23:59:59';

        $income = $this->subscriptionRevenue->totalsForYear($year, activePlayersOnly: true);
        $expenses = array_fill(1, 12, 0.0);

        Revenue::query()
            ->whereBetween('revenue_date', [$start, $end])
            ->get(['revenue_date', 'amount'])
            ->each(function (Revenue $revenue) use (&$income): void {
                $income[$revenue->revenue_date->month] += (float) $revenue->amount;
            });

        Expense::query()
            ->forTargetYear($year)
            ->get(['target_year', 'target_month', 'expense_date', 'amount'])
            ->each(function (Expense $expense) use (&$expenses): void {
                $expenses[$expense->resolvedTargetMonth()] += (float) $expense->amount;
            });

        $rows = [];

        foreach (Months::options() as $month => $label) {
            $rows[] = [
                'month' => $month,
                'label' => $label,
                'income' => $income[$month],
                'expenses' => $expenses[$month],
                'net' => $income[$month] - $expenses[$month],
            ];
        }

        return $this->chartCache[$year] = $rows;
    }

    public function incomeSources(int $year, int $month): array
    {
        [$start, $end] = $this->monthBounds($year, $month);

        $summary = $this->summary($year, $month);

        $revenues = Revenue::query()
            ->whereBetween('revenue_date', [$start, $end])
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $sources = [
            [
                'key' => 'subscriptions_cash',
                'label' => 'اشتراكات - كاش',
                'amount' => $summary['subscriptionCash'],
            ],
            [
                'key' => 'subscriptions_instapay',
                'label' => 'اشتراكات - إنستاباي',
                'amount' => $summary['subscriptionInstapay'],
            ],
        ];

        foreach (RevenueType::cases() as $type) {
            $amount = (float) ($revenues[$type->value] ?? 0);

            if ($amount > 0) {
                $sources[] = [
                    'key' => $type->value,
                    'label' => $type->getLabel(),
                    'amount' => $amount,
                ];
            }
        }

        $total = $summary['income'];

        return collect($sources)
            ->filter(fn (array $source) => $source['amount'] > 0)
            ->map(fn (array $source) => [
                ...$source,
                'percent' => $this->percentage($source['amount'], $total),
            ])
            ->values()
            ->all();
    }

    public function expenseStructure(int $year, int $month): array
    {
        $expenses = Expense::query()
            ->forTargetMonth($year, $month)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $total = (float) $expenses->sum();

        $items = collect(ExpenseCategory::cases())
            ->map(fn (ExpenseCategory $category) => [
                'key' => $category->value,
                'label' => $category->getLabel(),
                'amount' => (float) ($expenses[$category->value] ?? 0),
            ])
            ->filter(fn (array $item) => $item['amount'] > 0)
            ->map(fn (array $item) => [
                ...$item,
                'percent' => $this->percentage($item['amount'], $total),
            ])
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => $total,
            'salaryPercent' => $this->percentage(
                (float) ($expenses[ExpenseCategory::Salaries->value] ?? 0),
                $total,
            ),
        ];
    }

    public function arrears(int $year, int $month): array
    {
        $summary = $this->summary($year, $month);

        $unpaidCount = Subscription::query()
            ->forActivePlayers()
            ->where('year', $year)
            ->where('month', $month)
            ->where('arrears_amount', '>', 0)
            ->count();

        return [
            'required' => $summary['required'],
            'collected' => $summary['collected'],
            'cashCollected' => $summary['subscriptionCash'],
            'instapayCollected' => $summary['subscriptionInstapay'],
            'discount' => $summary['discount'],
            'arrears' => $summary['arrears'],
            'collectionRate' => $summary['collectionRate'],
            'subscriptionCount' => $summary['subscriptionCount'],
            'unpaidCount' => $unpaidCount,
        ];
    }

    public function payroll(int $year, int $month): array
    {
        $payroll = Payroll::query()
            ->withSum('items', 'net_salary')
            ->withSum('items', 'base_salary')
            ->withSum('items', 'bonus')
            ->withSum('items', 'other_additions')
            ->withSum('items', 'absence_deduction')
            ->withSum('items', 'other_deductions')
            ->withSum('items', 'advances')
            ->withSum('items', 'cafeteria_deduction')
            ->withCount('items')
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        $deductions = (float) ($payroll?->items_sum_absence_deduction ?? 0)
            + (float) ($payroll?->items_sum_other_deductions ?? 0)
            + (float) ($payroll?->items_sum_advances ?? 0)
            + (float) ($payroll?->items_sum_cafeteria_deduction ?? 0);

        return [
            'exists' => $payroll !== null,
            'status' => $payroll?->status?->getLabel() ?? 'لا يوجد كشف',
            'status_value' => $payroll?->status?->value,
            'items_count' => $payroll?->items_count ?? 0,
            'net_total' => (float) ($payroll?->items_sum_net_salary ?? 0),
            'base_total' => (float) ($payroll?->items_sum_base_salary ?? 0),
            'bonus_total' => (float) ($payroll?->items_sum_bonus ?? 0),
            'additions_total' => (float) ($payroll?->items_sum_other_additions ?? 0),
            'deductions_total' => $deductions,
        ];
    }

    public function yearlyTable(int $year): array
    {
        $chart = collect($this->incomeExpenseChart($year))->keyBy('month');

        $subscriptions = Subscription::query()
            ->forActivePlayers()
            ->where('year', $year)
            ->get(['month', 'required_amount', 'paid_amount', 'discount_amount', 'arrears_amount']);

        $required = array_fill(1, 12, 0.0);
        $collected = array_fill(1, 12, 0.0);
        $discount = array_fill(1, 12, 0.0);
        $arrears = array_fill(1, 12, 0.0);

        foreach ($subscriptions as $subscription) {
            $required[$subscription->month] += (float) $subscription->required_amount;
            $collected[$subscription->month] += (float) $subscription->paid_amount;
            $discount[$subscription->month] += (float) $subscription->discount_amount;
            $arrears[$subscription->month] += (float) $subscription->arrears_amount;
        }

        $rows = [];

        foreach (Months::options() as $month => $label) {
            $monthly = $chart->get($month);

            $rows[] = [
                'month' => $month,
                'label' => $label,
                'income' => (float) ($monthly['income'] ?? 0),
                'expenses' => (float) ($monthly['expenses'] ?? 0),
                'net' => (float) ($monthly['net'] ?? 0),
                'required' => $required[$month],
                'collected' => $collected[$month],
                'discount' => $discount[$month],
                'arrears' => $arrears[$month],
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'income' => array_sum(array_column($rows, 'income')),
                'expenses' => array_sum(array_column($rows, 'expenses')),
                'net' => array_sum(array_column($rows, 'net')),
                'required' => array_sum($required),
                'collected' => array_sum($collected),
                'discount' => array_sum($discount),
                'arrears' => array_sum($arrears),
            ],
        ];
    }

    private function monthBounds(int $year, int $month): array
    {
        $date = Carbon::create($year, $month, 1);

        return [
            $date->copy()->startOfMonth()->toDateString(),
            $date->copy()->endOfMonth()->toDateTimeString(),
        ];
    }

    private function percentage(float $value, float $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round($value / $total * 100, 1);
    }

    private function academyCounts(): array
    {
        return $this->academyCounts ??= [
            'activePlayers' => Player::query()
                ->where('status', PlayerStatus::Active->value)
                ->count(),
            'activeStaff' => Staff::query()
                ->where('is_active', true)
                ->count(),
        ];
    }
}
