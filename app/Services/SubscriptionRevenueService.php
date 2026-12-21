<?php

namespace App\Services;

use App\Enums\PaymentMethod;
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
            ->get(['amount', 'payment_method', 'paid_at']);

        $before = 0.0;
        $after = 0.0;
        $total = 0.0;
        $byDate = [];
        $beforeByMethod = $this->emptyMethodTotals();
        $afterByMethod = $this->emptyMethodTotals();
        $totalByMethod = $this->emptyMethodTotals();
        $byDateByMethod = [];

        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $method = $payment->payment_method?->value ?? PaymentMethod::Cash->value;
            $paidAt = $payment->paid_at;

            $total += $amount;
            $totalByMethod[$method] = ($totalByMethod[$method] ?? 0.0) + $amount;

            if ($paidAt->lt($start)) {
                $before += $amount;
                $beforeByMethod[$method] = ($beforeByMethod[$method] ?? 0.0) + $amount;

                continue;
            }

            if ($paidAt->gt($end)) {
                $after += $amount;
                $afterByMethod[$method] = ($afterByMethod[$method] ?? 0.0) + $amount;

                continue;
            }

            $date = $paidAt->toDateString();
            $byDate[$date] = ($byDate[$date] ?? 0.0) + $amount;
            $byDateByMethod[$date][$method] = ($byDateByMethod[$date][$method] ?? 0.0) + $amount;
        }

        return [
            'before' => $before,
            'byDate' => $byDate,
            'after' => $after,
            'total' => $total,
            'methods' => [
                'before' => $beforeByMethod,
                'byDate' => $byDateByMethod,
                'after' => $afterByMethod,
                'total' => $totalByMethod,
            ],
        ];
    }

    public function totalsByMethodForMonth(int $year, int $month, bool $activePlayersOnly = false): array
    {
        $totals = SubscriptionPayment::query()
            ->whereHas('subscription', fn ($query) => $query
                ->where('year', $year)
                ->where('month', $month)
                ->when($activePlayersOnly, fn ($query) => $query->forActivePlayers()))
            ->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        return [
            PaymentMethod::Cash->value => (float) ($totals[PaymentMethod::Cash->value] ?? 0),
            PaymentMethod::InstaPay->value => (float) ($totals[PaymentMethod::InstaPay->value] ?? 0),
        ];
    }

    private function emptyMethodTotals(): array
    {
        return [
            PaymentMethod::Cash->value => 0.0,
            PaymentMethod::InstaPay->value => 0.0,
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
