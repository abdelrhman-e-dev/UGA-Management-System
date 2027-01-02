<?php

namespace Tests\Feature\Services;

use App\Enums\PaymentMethod;
use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

        $this->assertSame(PaymentMethod::Cash, $payment->payment_method);

        $updated = $this->service->updatePayment($payment, [
            'amount' => 450,
            'payment_method' => PaymentMethod::InstaPay,
            'paid_at' => '2026-07-06',
        ]);

        $this->assertSame(PaymentMethod::InstaPay, $updated->payment_method);

        $subscription->refresh();

        $this->assertSame('450.00', $subscription->paid_amount);
        $this->assertSame('300.00', $subscription->arrears_amount);
        $this->assertSame('2026-07-06', $subscription->payment_date->toDateString());
    }

    public function test_it_creates_an_uncollected_subscription_for_the_current_month(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $group = $this->makeGroup(750);
        $player = $this->makePlayer($group);

        $subscription = $this->service->ensureCurrentMonthSubscription($player);

        $this->assertNotNull($subscription);
        $this->assertTrue($subscription->wasRecentlyCreated);
        $this->assertSame($player->id, $subscription->player_id);
        $this->assertSame($group->id, $subscription->training_group_id);
        $this->assertSame(2026, $subscription->year);
        $this->assertSame(7, $subscription->month);
        $this->assertSame('750.00', $subscription->required_amount);
        $this->assertSame('0.00', $subscription->paid_amount);
        $this->assertSame('0.00', $subscription->discount_amount);
        $this->assertSame('750.00', $subscription->arrears_amount);
        $this->assertNull($subscription->payment_date);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_it_does_not_duplicate_the_current_month_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $player = $this->makePlayer($this->makeGroup(750));

        $first = $this->service->ensureCurrentMonthSubscription($player);
        $second = $this->service->ensureCurrentMonthSubscription($player);

        $this->assertSame($first?->id, $second?->id);
        $this->assertFalse($second?->wasRecentlyCreated);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_it_updates_a_fully_unpaid_current_month_subscription_after_a_group_change(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $player = $this->makePlayer($this->makeGroup(750));
        $original = $this->service->ensureCurrentMonthSubscription($player);

        $newGroup = $this->makeGroup(900);
        $player->update(['training_group_id' => $newGroup->id]);

        $updated = $this->service->ensureCurrentMonthSubscription($player, updateUnpaid: true);

        $this->assertSame($original?->id, $updated?->id);
        $this->assertSame($newGroup->id, $updated?->training_group_id);
        $this->assertSame('900.00', $updated?->required_amount);
        $this->assertSame('900.00', $updated?->arrears_amount);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_it_preserves_a_partially_paid_subscription_after_a_group_change(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $originalGroup = $this->makeGroup(750);
        $player = $this->makePlayer($originalGroup);
        $subscription = $this->service->ensureCurrentMonthSubscription($player);

        $this->service->recordPayment($subscription, ['amount' => 300, 'paid_at' => '2026-07-10']);

        $newGroup = $this->makeGroup(900);
        $player->update(['training_group_id' => $newGroup->id]);

        $updated = $this->service->ensureCurrentMonthSubscription($player, updateUnpaid: true);

        $this->assertSame($subscription?->id, $updated?->id);
        $this->assertSame($originalGroup->id, $updated?->training_group_id);
        $this->assertSame('750.00', $updated?->required_amount);
        $this->assertSame('300.00', $updated?->paid_amount);
        $this->assertSame('450.00', $updated?->arrears_amount);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_it_does_nothing_for_a_player_without_a_group(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $player = $this->makePlayer();

        $this->assertNull($this->service->ensureCurrentMonthSubscription($player));
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_it_does_nothing_for_an_expired_player(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $player = $this->makePlayer($this->makeGroup(750), PlayerStatus::Expired);

        $this->assertNull($this->service->ensureCurrentMonthSubscription($player));
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_it_does_nothing_for_a_suspended_player(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $player = $this->makePlayer($this->makeGroup(750), PlayerStatus::Suspended);

        $this->assertNull($this->service->ensureCurrentMonthSubscription($player));
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_it_creates_current_month_subscriptions_only_for_active_players_and_is_idempotent(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $group = $this->makeGroup(750);
        $missing = $this->makePlayer($group);
        $existing = $this->makePlayer($group);
        $suspended = $this->makePlayer($group, PlayerStatus::Suspended);
        $expired = $this->makePlayer($group, PlayerStatus::Expired);
        $withoutGroup = $this->makePlayer();

        $existingSubscription = Subscription::create([
            'player_id' => $existing->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 300,
            'paid_amount' => 100,
            'discount_amount' => 0,
            'arrears_amount' => 200,
        ]);

        $this->assertSame(1, $this->service->ensureCurrentMonthSubscriptions());
        $this->assertSame(0, $this->service->ensureCurrentMonthSubscriptions());

        $this->assertDatabaseHas('subscriptions', [
            'player_id' => $missing->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
            'payment_date' => null,
        ]);
        $this->assertDatabaseHas('subscriptions', [
            'id' => $existingSubscription->id,
            'required_amount' => 300,
            'paid_amount' => 100,
            'arrears_amount' => 200,
        ]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $suspended->id]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $expired->id]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $withoutGroup->id]);
        $this->assertDatabaseCount('subscriptions', 2);
    }

    public function test_bulk_generation_can_run_as_a_dry_run(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $group = $this->makeGroup(750);
        $this->makePlayer($group);
        $this->makePlayer($group);

        $this->assertSame(2, $this->service->ensureCurrentMonthSubscriptions(dryRun: true));
        $this->assertDatabaseCount('subscriptions', 0);
    }

    private function makeGroup(string|float|int $fee = 750): TrainingGroup
    {
        $team = Team::create(['name' => 'Team '.uniqid(), 'is_active' => true]);

        return TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Group '.uniqid(),
            'default_fee' => $fee,
        ]);
    }

    private function makePlayer(?TrainingGroup $group = null, PlayerStatus $status = PlayerStatus::Active): Player
    {
        return Player::create([
            'full_name' => 'Player '.uniqid(),
            'training_group_id' => $group?->id,
            'status' => $status,
        ]);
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
