<?php

namespace Tests\Feature\Services;

use App\Enums\PaymentMethod;
use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Services\SubscriptionRevenueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionRevenueServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_buckets_payments_by_target_month(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 600,
            'paid_at' => '2026-11-20',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 100,
            'paid_at' => '2026-12-05',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 300,
            'paid_at' => '2027-01-15',
        ]);

        $result = app(SubscriptionRevenueService::class)->forMonth(2026, 12);

        $this->assertSame(600.0, $result['before']);
        $this->assertSame(['2026-12-05' => 100.0], $result['byDate']);
        $this->assertSame(300.0, $result['after']);
        $this->assertSame(1000.0, $result['total']);
    }

    public function test_it_totals_payments_for_the_target_month(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 600,
            'paid_at' => '2026-11-20',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 300,
            'paid_at' => '2027-01-15',
        ]);

        $this->assertSame(900.0, app(SubscriptionRevenueService::class)->totalForMonth(2026, 12));
        $this->assertSame(0.0, app(SubscriptionRevenueService::class)->totalForMonth(2026, 11));
        $this->assertSame(0.0, app(SubscriptionRevenueService::class)->totalForMonth(2027, 1));
    }

    public function test_it_groups_yearly_totals_by_target_month(): void
    {
        $december = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $december->id,
            'amount' => 600,
            'paid_at' => '2026-11-20',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $december->id,
            'amount' => 300,
            'paid_at' => '2027-01-15',
        ]);

        $january = $this->createSubscription(2027, 1, 500);

        SubscriptionPayment::create([
            'subscription_id' => $january->id,
            'amount' => 500,
            'paid_at' => '2026-12-20',
        ]);

        $service = app(SubscriptionRevenueService::class);

        $this->assertSame(900.0, $service->totalsForYear(2026)[12]);
        $this->assertSame(0.0, $service->totalsForYear(2026)[1]);
        $this->assertSame(500.0, $service->totalsForYear(2027)[1]);
    }

    public function test_it_can_limit_totals_to_active_players(): void
    {
        foreach ([PlayerStatus::Active, PlayerStatus::Suspended, PlayerStatus::Expired] as $status) {
            $subscription = $this->createSubscription(2026, 12, 1000, $status);

            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'amount' => 100,
                'paid_at' => '2026-12-05',
            ]);
        }

        $service = app(SubscriptionRevenueService::class);

        $this->assertSame(300.0, $service->totalForMonth(2026, 12));
        $this->assertSame(100.0, $service->totalForMonth(2026, 12, activePlayersOnly: true));
        $this->assertSame(300.0, $service->totalsForYear(2026)[12]);
        $this->assertSame(100.0, $service->totalsForYear(2026, activePlayersOnly: true)[12]);
    }

    public function test_it_groups_monthly_payments_by_method_for_active_players(): void
    {
        $active = $this->createSubscription(2026, 12, 1000, PlayerStatus::Active);

        SubscriptionPayment::create([
            'subscription_id' => $active->id,
            'amount' => 600,
            'payment_method' => PaymentMethod::Cash,
            'paid_at' => '2026-11-20',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $active->id,
            'amount' => 100,
            'payment_method' => PaymentMethod::InstaPay,
            'paid_at' => '2026-12-05',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $active->id,
            'amount' => 300,
            'payment_method' => PaymentMethod::InstaPay,
            'paid_at' => '2027-01-15',
        ]);

        $suspended = $this->createSubscription(2026, 12, 1000, PlayerStatus::Suspended);

        SubscriptionPayment::create([
            'subscription_id' => $suspended->id,
            'amount' => 500,
            'payment_method' => PaymentMethod::InstaPay,
            'paid_at' => '2026-12-05',
        ]);

        $service = app(SubscriptionRevenueService::class);
        $month = $service->forMonth(2026, 12);

        $this->assertSame([
            'before' => ['cash' => 600.0, 'instapay' => 0.0],
            'byDate' => ['2026-12-05' => ['instapay' => 600.0]],
            'after' => ['cash' => 0.0, 'instapay' => 300.0],
            'total' => ['cash' => 600.0, 'instapay' => 900.0],
        ], $month['methods']);

        $this->assertSame(
            ['cash' => 600.0, 'instapay' => 900.0],
            $service->totalsByMethodForMonth(2026, 12),
        );
        $this->assertSame(
            ['cash' => 600.0, 'instapay' => 400.0],
            $service->totalsByMethodForMonth(2026, 12, activePlayersOnly: true),
        );
    }

    private function createSubscription(int $year, int $month, float $required, PlayerStatus $status = PlayerStatus::Active): Subscription
    {
        $team = Team::create([
            'name' => 'فريق '.$year.'-'.$month.'-'.$status->value,
            'is_active' => true,
        ]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة '.$year.'-'.$month.'-'.$status->value,
            'default_fee' => $required,
        ]);

        $player = Player::create([
            'full_name' => 'لاعب '.$year.'-'.$month.'-'.$status->value,
            'training_group_id' => $group->id,
            'status' => $status,
        ]);

        return Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => $year,
            'month' => $month,
            'required_amount' => $required,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => $required,
        ]);
    }
}
