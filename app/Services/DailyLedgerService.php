<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Revenue;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DailyLedgerService
{
    public function forMonth(int $year, int $month): Collection
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $subscriptionIncome = SubscriptionPayment::query()
            ->whereBetween('paid_at', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE(paid_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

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

        return collect(range(1, $start->daysInMonth))
            ->map(function (int $day) use ($start, $subscriptionIncome, $revenueIncome, $expenses): array {
                $date = $start->copy()->day($day)->toDateString();

                $income = (float) ($subscriptionIncome[$date] ?? 0)
                    + (float) ($revenueIncome[$date] ?? 0);

                $expense = (float) ($expenses[$date] ?? 0);

                return [
                    'day' => $day,
                    'date' => $date,
                    'income' => $income,
                    'expenses' => $expense,
                    'net' => $income - $expense,
                ];
            });
    }
}
