<?php

namespace Tests\Feature\Filament;

use App\Enums\PaymentMethod;
use App\Enums\PlayerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\SubscriptionResource\Pages\CreateSubscription;
use App\Filament\Resources\SubscriptionResource\Pages\EditSubscription;
use App\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use App\Filament\Resources\SubscriptionResource\RelationManagers\PaymentsRelationManager;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Services\SubscriptionService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        Filament::setCurrentPanel(Filament::getPanel('admin'));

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
        $this->get('/admin/subscriptions/create')
            ->assertOk()
            ->assertSee('الفريق')
            ->assertSee('اختر الفريق أولًا')
            ->assertSee('المدفوعات')
            ->assertSee('إضافة دفعة');
        $this->get("/admin/subscriptions/{$subscription->id}/edit")->assertOk()->assertSee('دفعة أولى');
    }

    public function test_payments_relation_manager_records_instapay_payment(): void
    {
        $team = Team::create(['name' => 'Relation Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Relation Group',
            'default_fee' => 500,
        ]);
        $player = Player::create([
            'full_name' => 'Relation Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);
        $subscription = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 500,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 500,
        ]);

        Livewire::test(PaymentsRelationManager::class, [
            'ownerRecord' => $subscription,
            'pageClass' => EditSubscription::class,
        ])
            ->callTableAction('create', data: [
                'amount' => 250,
                'payment_method' => PaymentMethod::InstaPay->value,
                'paid_at' => '2026-07-12',
                'notes' => 'إنستاباي',
            ])
            ->assertHasNoTableActionErrors();

        $payment = SubscriptionPayment::query()->sole();

        $this->assertSame(PaymentMethod::InstaPay, $payment->payment_method);
        $this->assertSame('250.00', $payment->amount);

        $subscription->refresh();

        $this->assertSame('250.00', $subscription->paid_amount);
        $this->assertSame('250.00', $subscription->arrears_amount);
    }

    public function test_subscriptions_table_shows_the_team_instead_of_the_group(): void
    {
        $team = Team::create(['name' => 'Team Column', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Hidden Group Column',
            'default_fee' => 750,
        ]);
        $player = Player::create([
            'full_name' => 'Team Column Player',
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

        Livewire::test(ListSubscriptions::class)
            ->assertSee('Team Column')
            ->assertDontSee('Hidden Group Column')
            ->searchTable('Team Column')
            ->assertCanSeeTableRecords([$subscription]);
    }

    public function test_subscriptions_default_to_the_current_month(): void
    {
        $team = Team::create(['name' => 'Default Month Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Default Month Group',
            'default_fee' => 750,
        ]);

        $current = $this->createSubscriptionForMonth($group, 2026, 7, 'Current Month Player');
        $previous = $this->createSubscriptionForMonth($group, 2026, 6, 'Previous Month Player');
        $next = $this->createSubscriptionForMonth($group, 2026, 8, 'Next Month Player');

        Livewire::test(ListSubscriptions::class)
            ->assertCanSeeTableRecords([$current])
            ->assertCanNotSeeTableRecords([$previous, $next]);
    }

    public function test_opening_subscriptions_page_in_a_new_month_creates_due_renewals_for_active_players(): void
    {
        $this->travelTo(Carbon::create(2026, 8, 1, 9));

        $team = Team::create(['name' => 'Renewal Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Renewal Group',
            'default_fee' => 750,
        ]);

        $active = Player::create([
            'full_name' => 'Active Renewal Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);
        $suspended = Player::create([
            'full_name' => 'Suspended Renewal Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Suspended,
        ]);
        $expired = Player::create([
            'full_name' => 'Expired Renewal Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Expired,
        ]);
        $withoutGroup = Player::create([
            'full_name' => 'Groupless Renewal Player',
            'status' => PlayerStatus::Active,
        ]);

        $previous = Subscription::create([
            'player_id' => $active->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 250,
            'discount_amount' => 0,
            'arrears_amount' => 500,
        ]);

        $this->get('/admin/subscriptions')
            ->assertOk()
            ->assertSee('Active Renewal Player');

        $current = Subscription::query()
            ->where('player_id', $active->id)
            ->where('year', 2026)
            ->where('month', 8)
            ->sole();

        $this->assertSame($group->id, $current->training_group_id);
        $this->assertSame('750.00', $current->required_amount);
        $this->assertSame('0.00', $current->paid_amount);
        $this->assertSame('0.00', $current->discount_amount);
        $this->assertSame('750.00', $current->arrears_amount);
        $this->assertNull($current->payment_date);

        $previous->refresh();

        $this->assertSame('500.00', $previous->arrears_amount);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $suspended->id]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $expired->id]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $withoutGroup->id]);

        $this->get('/admin/subscriptions')->assertOk();

        $this->assertDatabaseCount('subscriptions', 2);
    }

    public function test_subscriptions_table_marks_players_with_previous_subscriptions(): void
    {
        $team = Team::create(['name' => 'History Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'History Group',
            'default_fee' => 750,
        ]);
        $withHistory = Player::create([
            'full_name' => 'Player With History',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);
        $withoutHistory = Player::create([
            'full_name' => 'Player Without History',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        Subscription::create([
            'player_id' => $withHistory->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 6,
            'required_amount' => 750,
            'paid_amount' => 750,
            'discount_amount' => 0,
            'arrears_amount' => 0,
        ]);
        $currentWithHistory = Subscription::create([
            'player_id' => $withHistory->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
        ]);
        $currentWithoutHistory = Subscription::create([
            'player_id' => $withoutHistory->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
        ]);

        Livewire::test(ListSubscriptions::class)
            ->assertTableColumnStateSet('has_previous_subscriptions', 'سابقة', $currentWithHistory->getKey())
            ->assertTableColumnStateSet('has_previous_subscriptions', null, $currentWithoutHistory->getKey());
    }

    public function test_month_rollover_resets_persisted_period_filters_and_keeps_other_filters(): void
    {
        $this->travelTo(Carbon::create(2026, 8, 1, 12));

        $team = Team::create(['name' => 'Filter Team A', 'is_active' => true]);
        $otherTeam = Team::create(['name' => 'Filter Team B', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Filter Group A',
            'default_fee' => 750,
        ]);
        $otherGroup = TrainingGroup::create([
            'team_id' => $otherTeam->id,
            'name' => 'Filter Group B',
            'default_fee' => 750,
        ]);

        $june = $this->createSubscriptionForMonth($group, 2026, 6, 'June Team A Player');
        $august = $this->createSubscriptionForMonth($group, 2026, 8, 'August Team A Player');
        $otherTeamAugust = $this->createSubscriptionForMonth($otherGroup, 2026, 8, 'August Team B Player');

        $filtersKey = 'tables.'.md5(ListSubscriptions::class).'_filters';

        session()->put($filtersKey, [
            'year' => ['value' => '2026'],
            'month' => ['value' => '6'],
            'team_id' => ['value' => (string) $team->id],
        ]);
        session()->put('subscriptions.filter_period', '2026-06');

        Livewire::test(ListSubscriptions::class)
            ->assertCanSeeTableRecords([$august])
            ->assertCanNotSeeTableRecords([$june, $otherTeamAugust]);

        $this->assertSame('2026-08', session('subscriptions.filter_period'));
        $this->assertSame((string) $team->id, session($filtersKey)['team_id']['value']);
        $this->assertSame('2026', session($filtersKey)['year']['value']);
        $this->assertSame('8', session($filtersKey)['month']['value']);
    }

    public function test_subscriptions_can_be_filtered_by_team_and_payment_date(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $otherTeam = Team::create(['name' => 'فريق آخر', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 750,
        ]);

        $otherGroup = TrainingGroup::create([
            'team_id' => $otherTeam->id,
            'name' => 'مجموعة ب',
            'default_fee' => 750,
        ]);

        $player = Player::create([
            'full_name' => 'محمد أحمد',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $otherPlayer = Player::create([
            'full_name' => 'أحمد محمد',
            'training_group_id' => $otherGroup->id,
            'status' => PlayerStatus::Active,
        ]);

        $subscription = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 300,
            'discount_amount' => 0,
            'arrears_amount' => 450,
            'payment_date' => '2026-07-10',
        ]);

        $otherSubscription = Subscription::create([
            'player_id' => $otherPlayer->id,
            'training_group_id' => $otherGroup->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 750,
            'paid_amount' => 300,
            'discount_amount' => 0,
            'arrears_amount' => 450,
            'payment_date' => '2026-07-20',
        ]);

        Livewire::test(ListSubscriptions::class)
            ->assertTableFilterExists('team_id')
            ->assertTableFilterExists('payment_date')
            ->assertCanSeeTableRecords([$subscription, $otherSubscription])
            ->filterTable('team_id', $team->id)
            ->assertCanSeeTableRecords([$subscription])
            ->assertCanNotSeeTableRecords([$otherSubscription]);

        Livewire::test(ListSubscriptions::class)
            ->filterTable('payment_date', [
                'from' => '2026-07-01',
                'until' => '2026-07-31',
            ])
            ->assertCanSeeTableRecords([$subscription])
            ->assertCanNotSeeTableRecords([$otherSubscription]);
    }

    public function test_creating_subscription_selects_a_team_player_and_group(): void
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

        Livewire::test(CreateSubscription::class)
            ->fillForm([
                'team_id' => $team->id,
                'player_id' => $player->id,
                'year' => 2026,
                'month' => 7,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $subscription = Subscription::query()->sole();

        $this->assertSame($player->id, $subscription->player_id);
        $this->assertSame($group->id, $subscription->training_group_id);
        $this->assertSame('750.00', $subscription->required_amount);
        $this->assertSame('0.00', $subscription->paid_amount);
        $this->assertSame('750.00', $subscription->arrears_amount);
    }

    public function test_creating_subscription_with_payments_calculates_totals(): void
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

        Livewire::test(CreateSubscription::class)
            ->fillForm([
                'team_id' => $team->id,
                'player_id' => $player->id,
                'year' => 2026,
                'month' => 7,
                'payments' => [
                    [
                        'amount' => 300,
                        'payment_method' => PaymentMethod::Cash->value,
                        'paid_at' => '2026-07-10',
                        'notes' => 'دفعة أولى',
                    ],
                    [
                        'amount' => 200,
                        'payment_method' => PaymentMethod::InstaPay->value,
                        'paid_at' => '2026-07-20',
                        'notes' => 'دفعة ثانية',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $subscription = Subscription::query()->sole();

        $this->assertSame('500.00', $subscription->paid_amount);
        $this->assertSame('250.00', $subscription->arrears_amount);
        $this->assertSame('2026-07-20', $subscription->payment_date->toDateString());
        $this->assertDatabaseHas('subscription_payments', [
            'subscription_id' => $subscription->id,
            'amount' => 300,
            'payment_method' => PaymentMethod::Cash->value,
            'paid_at' => '2026-07-10 00:00:00',
            'notes' => 'دفعة أولى',
        ]);
        $this->assertDatabaseHas('subscription_payments', [
            'subscription_id' => $subscription->id,
            'amount' => 200,
            'payment_method' => PaymentMethod::InstaPay->value,
            'paid_at' => '2026-07-20 00:00:00',
            'notes' => 'دفعة ثانية',
        ]);
    }

    public function test_edit_subscription_does_not_show_create_payments_repeater(): void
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

        Livewire::test(EditSubscription::class, ['record' => $subscription->getRouteKey()])
            ->assertFormFieldDoesNotExist('payments');
    }

    public function test_editing_subscription_keeps_payments_when_create_repeater_is_hidden(): void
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
            'paid_amount' => 300,
            'discount_amount' => 0,
            'arrears_amount' => 450,
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 300,
            'paid_at' => '2026-07-10',
        ]);

        Livewire::test(EditSubscription::class, ['record' => $subscription->getRouteKey()])
            ->fillForm([
                'required_amount' => 750,
                'discount_amount' => 0,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $subscription->refresh();

        $this->assertSame('300.00', $subscription->paid_amount);
        $this->assertSame('450.00', $subscription->arrears_amount);
        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_subscription_player_must_belong_to_the_selected_team(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $otherTeam = Team::create(['name' => 'فريق آخر', 'is_active' => true]);
        $otherGroup = TrainingGroup::create([
            'team_id' => $otherTeam->id,
            'name' => 'مجموعة أخرى',
            'default_fee' => 750,
        ]);
        $otherPlayer = Player::create([
            'full_name' => 'لاعب آخر',
            'training_group_id' => $otherGroup->id,
            'status' => PlayerStatus::Active,
        ]);

        Livewire::test(CreateSubscription::class)
            ->fillForm([
                'team_id' => $team->id,
                'player_id' => $otherPlayer->id,
                'year' => 2026,
                'month' => 7,
            ])
            ->call('create')
            ->assertHasFormErrors(['player_id']);

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_edit_subscription_prefills_team_from_the_selected_group(): void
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

        Livewire::test(EditSubscription::class, ['record' => $subscription->getRouteKey()])
            ->assertFormSet([
                'team_id' => $team->id,
                'player_id' => $player->id,
                'training_group_id' => $group->id,
            ]);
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

    public function test_outstanding_arrears_only_include_active_players(): void
    {
        $team = Team::create(['name' => 'Outstanding Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Outstanding Group',
            'default_fee' => 750,
        ]);

        $active = $this->createSubscriptionForMonth($group, 2026, 7, 'Active Player', PlayerStatus::Active);
        $suspended = $this->createSubscriptionForMonth($group, 2026, 7, 'Suspended Player', PlayerStatus::Suspended);
        $expired = $this->createSubscriptionForMonth($group, 2026, 7, 'Expired Player', PlayerStatus::Expired);

        Livewire::test(ListSubscriptions::class)
            ->filterTable('has_arrears', true)
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$suspended, $expired]);
    }

    private function createSubscriptionForMonth(
        TrainingGroup $group,
        int $year,
        int $month,
        string $playerName,
        PlayerStatus $status = PlayerStatus::Active,
    ): Subscription {
        $player = Player::create([
            'full_name' => $playerName,
            'training_group_id' => $group->id,
            'status' => $status,
        ]);

        return Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => $year,
            'month' => $month,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
        ]);
    }
}
