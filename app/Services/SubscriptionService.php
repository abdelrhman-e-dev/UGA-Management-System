<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PlayerStatus;
use App\Models\Player;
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

    public function ensureCurrentMonthSubscriptions(bool $dryRun = false): int
    {
        $now = now();
        $created = 0;

        Player::query()
            ->where('status', PlayerStatus::Active->value)
            ->whereNotNull('training_group_id')
            ->whereDoesntHave('subscriptions', fn ($query) => $query
                ->where('year', $now->year)
                ->where('month', $now->month))
            ->chunkById(200, function ($players) use ($dryRun, &$created): void {
                foreach ($players as $player) {
                    if ($dryRun) {
                        $created++;

                        continue;
                    }

                    $subscription = $this->ensureCurrentMonthSubscription($player);

                    if ($subscription?->wasRecentlyCreated) {
                        $created++;
                    }
                }
            });

        return $created;
    }

    public function ensureCurrentMonthSubscription(Player $player, bool $updateUnpaid = false): ?Subscription
    {
        if (blank($player->training_group_id) || $player->status !== PlayerStatus::Active) {
            return null;
        }

        $group = $player->trainingGroup()->first();

        if (! $group) {
            return null;
        }

        $required = $this->normalize($group->default_fee);
        $now = now();

        $subscription = Subscription::query()->firstOrCreate(
            [
                'player_id' => $player->id,
                'year' => $now->year,
                'month' => $now->month,
            ],
            [
                'training_group_id' => $group->id,
                'required_amount' => $required,
                'paid_amount' => '0.00',
                'discount_amount' => '0.00',
                'arrears_amount' => $required,
            ],
        );

        if ($subscription->wasRecentlyCreated || ! $updateUnpaid) {
            return $subscription;
        }

        if (! $this->isFullyUnpaid($subscription)) {
            return $subscription;
        }

        if ((int) $subscription->training_group_id === (int) $group->id
            && $this->normalize($subscription->required_amount) === $required) {
            return $subscription;
        }

        $subscription->update([
            'training_group_id' => $group->id,
            'required_amount' => $required,
            'arrears_amount' => $this->calculateArrears($required, $subscription->paid_amount, $subscription->discount_amount),
        ]);

        return $subscription->refresh();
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
                'payment_method' => $data['payment_method'] ?? PaymentMethod::Cash,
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
                'payment_method' => $data['payment_method'] ?? $payment->payment_method,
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

    private function isFullyUnpaid(Subscription $subscription): bool
    {
        return $this->normalize($subscription->paid_amount) === '0.00'
            && $this->normalize($subscription->discount_amount) === '0.00'
            && ! $subscription->payments()->exists();
    }

    private function normalize(string|float|int|null $value): string
    {
        return bcadd((string) ($value ?? 0), '0', 2);
    }
}
