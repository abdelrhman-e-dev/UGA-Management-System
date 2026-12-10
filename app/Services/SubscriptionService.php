<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function calculateArrears(string|float|int|null $required, string|float|int|null $paid, string|float|int|null $discount): string
    {
        return bcsub(
            $this->normalize($required),
            bcadd($this->normalize($paid), $this->normalize($discount), 2),
            2,
        );
    }

    public function syncTotals(Subscription $subscription): Subscription
    {
        $paid = $this->normalize($subscription->payments()->sum('amount'));
        $required = $this->normalize($subscription->required_amount);
        $discount = $this->normalize($subscription->discount_amount);

        $subscription->update([
            'paid_amount' => $paid,
            'arrears_amount' => $this->calculateArrears($required, $paid, $discount),
            'payment_date' => $subscription->payments()->max('paid_at'),
        ]);

        return $subscription->refresh();
    }

    public function recordPayment(Subscription $subscription, array $data): SubscriptionPayment
    {
        return DB::transaction(function () use ($subscription, $data) {
            $payment = $subscription->payments()->create([
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncTotals($subscription);

            return $payment;
        });
    }

    public function updatePayment(SubscriptionPayment $payment, array $data): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment, $data) {
            $payment->update([
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'] ?? $payment->paid_at,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncTotals($payment->subscription);

            return $payment;
        });
    }

    public function deletePayment(SubscriptionPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $subscription = $payment->subscription;

            $payment->delete();

            $this->syncTotals($subscription);
        });
    }

    private function normalize(string|float|int|null $value): string
    {
        return bcadd((string) ($value ?? 0), '0', 2);
    }
}
