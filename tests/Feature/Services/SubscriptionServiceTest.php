<?php

namespace Tests\Feature\Services;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    private SubscriptionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(SubscriptionService::class);
    }

    public function test_arrears_formula(): void
    {
        $this->assertSame('450.00', $this->service->calculateArrears(750, 300, 0));
        $this->assertSame('0.00', $this->service->calculateArrears(750, 650, 100));
        $this->assertSame('-100.00', $this->service->calculateArrears(500, 600, 0));
    }

    public function test_arrears_without_payments_equals_required_minus_discount(): void
    {
        $subscription = $this->makeSubscription(required: 750, discount: 0);

        $subscription = $this->service->syncTotals($subscription);

        $this->assertSame('0.00', $subscription->paid_amount);
        $this->assertSame('750.00', $subscription->arrears_amount);
        $this->assertNull($subscription->payment_date);
    }

    public function test_partial_payments_reduce_arrears(): void
    {
        $subscription = $this->makeSubscription(required: 750);

        $this->service->recordPayment($subscription, ['amount' => 300, 'paid_at' => '2026-07-05']);
        $this->service->recordPayment($subscription, ['amount' => 200, 'paid_at' => '2026-07-20']);

        $subscription->refresh();

        $this->assertSame('500.00', $subscription->paid_amount);
        $this->assertSame('250.00', $subscription->arrears_amount);
        $this->assertSame('2026-07-20', $subscription->payment_date->toDateString());
    }

    public function test_discount_reduces_arrears(): void
    {
        $subscription = $this->makeSubscription(required: 750, discount: 100);

        $this->service->recordPayment($subscription, ['amount' => 650, 'paid_at' => '2026-07-10']);

        $subscription->refresh();

        $this->assertSame('650.00', $subscription->paid_amount);
        $this->assertSame('0.00', $subscription->arrears_amount);
    }

    public function test_overpayment_produces_negative_arrears(): void
    {
        $subscription = $this->makeSubscription(required: 500);

        $this->service->recordPayment($subscription, ['amount' => 600, 'paid_at' => '2026-07-10']);

        $subscription->refresh();

        $this->assertSame('600.00', $subscription->paid_amount);
        $this->assertSame('-100.00', $subscription->arrears_amount);
    }

    public function test_deleting_payment_recalculates_totals(): void
    {
        $subscription = $this->makeSubscription(required: 750);

        $this->service->recordPayment($subscription, ['amount' => 300, 'paid_at' => '2026-07-05']);
        $second = $this->service->recordPayment($subscription, ['amount' => 200, 'paid_at' => '2026-07-20']);

        $this->service->deletePayment($second);

        $subscription->refresh();

        $this->assertSame('300.00', $subscription->paid_amount);
        $this->assertSame('450.00', $subscription->arrears_amount);
        $this->assertSame('2026-07-05', $subscription->payment_date->toDateString());
    }

    public function test_updating_payment_recalculates_totals(): void
    {
        $subscription = $this->makeSubscription(required: 750);

        $payment = $this->service->recordPayment($subscription, ['amount' => 300, 'paid_at' => '2026-07-05']);

        $this->service->updatePayment($payment, ['amount' => 450, 'paid_at' => '2026-07-06']);

        $subscription->refresh();

        $this->assertSame('450.00', $subscription->paid_amount);
        $this->assertSame('300.00', $subscription->arrears_amount);
        $this->assertSame('2026-07-06', $subscription->payment_date->toDateString());
    }

    private function makeSubscription(string|float|int $required = 750, string|float|int $discount = 0): Subscription
    {
        $team = Team::create(['name' => 'فريق', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة',
            'default_fee' => $required,
        ]);

        $player = Player::create([
            'code' => 'P-'.uniqid(),
            'full_name' => 'لاعب اختبار',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        return Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => $required,
            'paid_amount' => 0,
            'discount_amount' => $discount,
            'arrears_amount' => 0,
        ]);
    }
}
