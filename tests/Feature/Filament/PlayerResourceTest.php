<?php

namespace Tests\Feature\Filament;

use App\Enums\PlayerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\PlayerResource\Pages\CreatePlayer;
use App\Filament\Resources\PlayerResource\Pages\EditPlayer;
use App\Filament\Resources\PlayerResource\Pages\ListPlayers;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Services\SubscriptionService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_players_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);

        $player = Player::create([
            'code' => 'P-001',
            'full_name' => 'محمد أحمد',
            'phone' => '01000000000',
            'guardian_phone' => '01100000000',
            'guardian_phone_2' => '01200000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $this->get('/admin/players')->assertOk()->assertSee($player->full_name);
        $this->get('/admin/players/create')
            ->assertOk()
            ->assertDontSee('كود اللاعب')
            ->assertSee('هاتف ولي الأمر 2')
            ->assertSee('الفريق')
            ->assertSee('اختر الفريق أولًا');
        $this->get("/admin/players/{$player->id}/edit")->assertOk()->assertSee($player->code);
    }

    public function test_players_can_be_filtered_by_team(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $otherTeam = Team::create(['name' => 'فريق آخر', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);
        $otherGroup = TrainingGroup::create([
            'team_id' => $otherTeam->id,
            'name' => 'مجموعة ب',
            'default_fee' => 500,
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

        Livewire::test(ListPlayers::class)
            ->assertCanSeeTableRecords([$player, $otherPlayer])
            ->filterTable('team_id', $team->id)
            ->assertCanSeeTableRecords([$player])
            ->assertCanNotSeeTableRecords([$otherPlayer]);
    }

    public function test_player_code_is_generated_automatically(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);

        $player = Player::create([
            'full_name' => 'لاعب جديد',
            'guardian_phone' => '01100000000',
            'guardian_phone_2' => '01200000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $this->assertMatchesRegularExpression('/^P-\d{4}$/', $player->code);
        $this->assertSame('01200000000', $player->guardian_phone_2);
    }

    public function test_creating_player_saves_a_group_from_the_selected_team(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);

        Livewire::test(CreatePlayer::class)
            ->fillForm([
                'full_name' => 'محمد أحمد',
                'guardian_phone' => '01100000000',
                'team_id' => $team->id,
                'training_group_id' => $group->id,
                'status' => PlayerStatus::Active->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $player = Player::query()->where('full_name', 'محمد أحمد')->sole();

        $this->assertSame($group->id, $player->training_group_id);
    }

    public function test_creating_player_creates_a_current_month_uncollected_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $team = Team::create(['name' => 'Auto Subscription Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Auto Subscription Group',
            'default_fee' => 500,
        ]);

        Livewire::test(CreatePlayer::class)
            ->fillForm([
                'full_name' => 'Auto Subscription Player',
                'guardian_phone' => '01100000000',
                'team_id' => $team->id,
                'training_group_id' => $group->id,
                'status' => PlayerStatus::Active->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $player = Player::query()->where('full_name', 'Auto Subscription Player')->sole();
        $subscription = $player->subscriptions()->sole();

        $this->assertSame($group->id, $subscription->training_group_id);
        $this->assertSame(2026, $subscription->year);
        $this->assertSame(7, $subscription->month);
        $this->assertSame('500.00', $subscription->required_amount);
        $this->assertSame('0.00', $subscription->paid_amount);
        $this->assertSame('500.00', $subscription->arrears_amount);
    }

    public function test_creating_an_expired_player_does_not_create_a_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $team = Team::create(['name' => 'Expired Subscription Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Expired Subscription Group',
            'default_fee' => 500,
        ]);

        Livewire::test(CreatePlayer::class)
            ->fillForm([
                'full_name' => 'Expired Subscription Player',
                'guardian_phone' => '01100000000',
                'team_id' => $team->id,
                'training_group_id' => $group->id,
                'status' => PlayerStatus::Expired->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $player = Player::query()->where('full_name', 'Expired Subscription Player')->sole();

        $this->assertDatabaseMissing('subscriptions', ['player_id' => $player->id]);
    }

    public function test_assigning_a_group_to_an_existing_player_creates_the_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $team = Team::create(['name' => 'Assign Group Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Assign Group',
            'default_fee' => 500,
        ]);
        $player = Player::create([
            'full_name' => 'Assign Group Player',
            'guardian_phone' => '01100000000',
            'status' => PlayerStatus::Active,
        ]);

        Livewire::test(EditPlayer::class, ['record' => $player->getRouteKey()])
            ->fillForm([
                'team_id' => $team->id,
                'training_group_id' => $group->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $subscription = $player->refresh()->subscriptions()->sole();

        $this->assertSame($group->id, $subscription->training_group_id);
        $this->assertSame(2026, $subscription->year);
        $this->assertSame(7, $subscription->month);
        $this->assertSame('500.00', $subscription->arrears_amount);
    }

    public function test_changing_group_updates_a_fully_unpaid_current_month_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $team = Team::create(['name' => 'Group Change Team', 'is_active' => true]);
        $originalGroup = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Original Group',
            'default_fee' => 500,
        ]);
        $newGroup = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'New Group',
            'default_fee' => 700,
        ]);
        $player = Player::create([
            'full_name' => 'Group Change Player',
            'guardian_phone' => '01100000000',
            'training_group_id' => $originalGroup->id,
            'status' => PlayerStatus::Active,
        ]);
        $subscription = app(SubscriptionService::class)->ensureCurrentMonthSubscription($player);

        Livewire::test(EditPlayer::class, ['record' => $player->getRouteKey()])
            ->fillForm([
                'team_id' => $team->id,
                'training_group_id' => $newGroup->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $subscription->refresh();

        $this->assertSame($newGroup->id, $subscription->training_group_id);
        $this->assertSame('700.00', $subscription->required_amount);
        $this->assertSame('700.00', $subscription->arrears_amount);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_activating_a_player_creates_a_current_month_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $team = Team::create(['name' => 'Activation Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Activation Group',
            'default_fee' => 500,
        ]);
        $player = Player::create([
            'full_name' => 'Reactivated Player',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Suspended,
        ]);

        $this->assertDatabaseCount('subscriptions', 0);

        Livewire::test(EditPlayer::class, ['record' => $player->getRouteKey()])
            ->fillForm(['status' => PlayerStatus::Active->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $subscription = $player->refresh()->subscriptions()->sole();

        $this->assertSame($group->id, $subscription->training_group_id);
        $this->assertSame(2026, $subscription->year);
        $this->assertSame(7, $subscription->month);
        $this->assertSame('500.00', $subscription->arrears_amount);
    }

    public function test_player_group_must_belong_to_the_selected_team(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $otherTeam = Team::create(['name' => 'فريق آخر', 'is_active' => true]);
        $otherGroup = TrainingGroup::create([
            'team_id' => $otherTeam->id,
            'name' => 'مجموعة أخرى',
            'default_fee' => 500,
        ]);

        Livewire::test(CreatePlayer::class)
            ->fillForm([
                'full_name' => 'محمد أحمد',
                'guardian_phone' => '01100000000',
                'team_id' => $team->id,
                'training_group_id' => $otherGroup->id,
                'status' => PlayerStatus::Active->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['training_group_id']);

        $this->assertDatabaseMissing('players', ['full_name' => 'محمد أحمد']);
    }

    public function test_edit_player_prefills_team_from_the_selected_group(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);
        $player = Player::create([
            'full_name' => 'محمد أحمد',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        Livewire::test(EditPlayer::class, ['record' => $player->getRouteKey()])
            ->assertFormSet([
                'team_id' => $team->id,
                'training_group_id' => $group->id,
            ]);
    }

    public function test_player_with_subscriptions_cannot_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);

        $player = Player::create([
            'full_name' => 'محمد أحمد',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 500,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 500,
        ]);

        Livewire::test(ListPlayers::class)
            ->callTableAction('delete', $player)
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('players', ['id' => $player->id]);
    }

    public function test_player_without_subscriptions_can_be_deleted(): void
    {
        $player = Player::create([
            'full_name' => 'محمد أحمد',
            'status' => PlayerStatus::Active,
        ]);

        Livewire::test(ListPlayers::class)
            ->callTableAction('delete', $player);

        $this->assertDatabaseMissing('players', ['id' => $player->id]);
    }
}
