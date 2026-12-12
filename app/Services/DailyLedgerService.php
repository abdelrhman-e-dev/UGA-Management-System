<?php

namespace App\Services;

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

        $revenueIncome = Revenue::query()
            ->whereBetween('revenue_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE(revenue_date) as date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $expenses = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE(expense_date) as date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $rows = collect();

        if ($subscriptionIncome['before'] > 0) {
            $rows->push($this->subscriptionRow(
                'before',
                'اشتراكات محصلة قبل بداية الشهر',
                $subscriptionIncome['before'],
            ));
        }

        foreach (range(1, $start->daysInMonth) as $day) {
            $date = $start->copy()->day($day)->toDateString();

            $income = (float) ($subscriptionIncome['byDate'][$date] ?? 0)
                + (float) ($revenueIncome[$date] ?? 0);

            $expense = (float) ($expenses[$date] ?? 0);

            $rows->push([
                'type' => 'day',
                'label' => null,
                'day' => $day,
                'date' => $date,
                'income' => $income,
                'expenses' => $expense,
                'net' => $income - $expense,
            ]);
        }

        if ($subscriptionIncome['after'] > 0) {
            $rows->push($this->subscriptionRow(
                'after',
                'متأخرات محصلة بعد نهاية الشهر',
                $subscriptionIncome['after'],
            ));
        }

        return $rows;
    }

    private function subscriptionRow(string $type, string $label, float $amount): array
    {
        return [
            'type' => $type,
            'label' => $label,
            'day' => null,
            'date' => null,
            'income' => $amount,
            'expenses' => 0.0,
            'net' => $amount,
        ];
    }
}
