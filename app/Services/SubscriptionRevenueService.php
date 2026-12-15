<?php

namespace App\Services;

use App\Models\SubscriptionPayment;
use Illuminate\Support\Carbon;

class SubscriptionRevenueService
{
    public function forMonth(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        $payments = SubscriptionPayment::query()
            ->whereHas('subscription', fn ($query) => $query
                ->where('year', $year)
                ->where('month', $month))
            ->get(['amount', 'paid_at']);

        $before = 0.0;
        $after = 0.0;
        $total = 0.0;
        $byDate = [];

        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $paidAt = $payment->paid_at;

            $total += $amount;

            if ($paidAt->lt($start)) {
                $before += $amount;

                continue;
            }

            if ($paidAt->gt($end)) {
                $after += $amount;

                continue;
            }

            $date = $paidAt->toDateString();
            $byDate[$date] = ($byDate[$date] ?? 0.0) + $amount;
        }

        return [
            'before' => $before,
            'byDate' => $byDate,
            'after' => $after,
            'total' => $total,
        ];
    }

    public function totalForMonth(int $year, int $month, bool $activePlayersOnly = false): float
    {
        return (float) SubscriptionPayment::query()
            ->whereHas('subscription', fn ($query) => $query
                ->where('year', $year)
                ->where('month', $month)
                ->when($activePlayersOnly, fn ($query) => $query->forActivePlayers()))
            ->sum('amount');
    }

    public function totalsForYear(int $year, bool $activePlayersOnly = false): array
    {
        $totals = array_fill(1, 12, 0.0);

        SubscriptionPayment::query()
            ->join('subscriptions', 'subscriptions.id', '=', 'subscription_payments.subscription_id')
            ->where('subscriptions.year', $year)
            ->when($activePlayersOnly, fn ($query) => $query->whereHas(
                'subscription',
                fn ($query) => $query->forActivePlayers(),
            ))
            ->selectRaw('subscriptions.month as target_month, SUM(subscription_payments.amount) as total')
            ->groupBy('subscriptions.month')
            ->get()
            ->each(function ($row) use (&$totals): void {
                $month = (int) $row->target_month;

                if ($month >= 1 && $month <= 12) {
                    $totals[$month] = (float) $row->total;
                }
            });

        return $totals;
    }
}
