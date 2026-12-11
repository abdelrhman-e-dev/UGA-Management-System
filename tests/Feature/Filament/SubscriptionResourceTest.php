<?php

namespace Tests\Feature\Filament;

use App\Enums\PlayerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_subscription_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 750,
        ]);

        $player = Player::create([
            'code' => 'P-001',
            'full_name' => 'محمد أحمد',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $subscription = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
        ]);

        app(SubscriptionService::class)->recordPayment($subscription, [
            'amount' => 300,
            'paid_at' => '2026-07-10',
            'notes' => 'دفعة أولى',
        ]);

        $this->get('/admin/subscriptions')->assertOk()->assertSee($player->full_name);
        $this->get('/admin/subscriptions/create')->assertOk();
        $this->get("/admin/subscriptions/{$subscription->id}/edit")->assertOk()->assertSee('دفعة أولى');
    }

    public function test_subscription_with_payments_can_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 750,
        ]);

        $player = Player::create([
            'full_name' => 'محمد أحمد',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $subscription = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
        ]);

        app(SubscriptionService::class)->recordPayment($subscription, [
            'amount' => 300,
            'paid_at' => '2026-07-10',
            'notes' => 'دفعة أولى',
        ]);

        $payment = SubscriptionPayment::query()->firstOrFail();

        Livewire::test(ListSubscriptions::class)
            ->callTableAction('delete', $subscription);

        $this->assertDatabaseMissing('subscriptions', ['id' => $subscription->id]);
        $this->assertDatabaseMissing('subscription_payments', ['id' => $payment->id]);
    }
}
