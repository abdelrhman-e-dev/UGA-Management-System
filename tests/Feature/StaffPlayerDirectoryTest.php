<?php

namespace Tests\Feature;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TrainingGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StaffPlayerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_player_directory_without_payment_status_or_amounts(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Team One');
        $group = $this->createGroup($team);
        $player = $this->createPlayer($group, 'Directory Player', '01011111111');
        $this->createSubscription($player, 2026, 12, '1234.56', '1234.56');

        $this->get('/staff/players')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('بيانات اللاعبين')
            ->assertSee('Directory Player')
            ->assertSee('Team One')
            ->assertSee('01011111111')
            ->assertSee('إضافة لاعب')
            ->assertSee('تعديل')
            ->assertSee('name="robots" content="noindex, nofollow"', false)
            ->assertSeeInOrder(['اسم اللاعب', 'الفريق', 'هاتف ولي الأمر', 'إجراءات'])
            ->assertDontSee('حالة السداد')
            ->assertDontSee('>مدفوع<', false)
            ->assertDontSee('غير مدفوع')
            ->assertDontSee('status-badge')
            ->assertDontSee('1234.56')
            ->assertDontSee('1,234.56')
            ->assertDontSee('قيمة الاشتراك');
    }

    public function test_search_matches_player_name_or_team_name(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $lions = $this->createTeam('Lions Squad');
        $tigers = $this->createTeam('Tigers Squad');
        $lionsGroup = $this->createGroup($lions);
        $tigersGroup = $this->createGroup($tigers);

        $this->createPlayer($lionsGroup, 'Omar Hassan');
        $this->createPlayer($tigersGroup, 'Ali Mohamed');

        $this->get('/staff/players?q=Lions')
            ->assertOk()
            ->assertSee('Omar Hassan')
            ->assertDontSee('Ali Mohamed');

        $this->get('/staff/players?q=Ali')
            ->assertOk()
            ->assertSee('Ali Mohamed')
            ->assertDontSee('Omar Hassan');
    }

    public function test_team_filter_returns_only_players_from_the_selected_team(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $firstTeam = $this->createTeam('First Team');
        $secondTeam = $this->createTeam('Second Team');
        $firstGroup = $this->createGroup($firstTeam);
        $secondGroup = $this->createGroup($secondTeam);

        $this->createPlayer($firstGroup, 'First Team Player');
        $this->createPlayer($secondGroup, 'Second Team Player');

        $this->get('/staff/players?team='.$firstTeam->id)
            ->assertOk()
            ->assertSee('First Team Player')
            ->assertDontSee('Second Team Player');
    }

    public function test_pagination_preserves_search_and_team_filters(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Pagination Team');
        $group = $this->createGroup($team);

        foreach (range(1, 26) as $index) {
            $this->createPlayer($group, sprintf('Pagination Player %02d', $index));
        }

        $query = http_build_query([
            'q' => 'Pagination',
            'team' => $team->id,
        ]);

        $this->get('/staff/players?'.$query)
            ->assertOk()
            ->assertSee('Pagination Player 01')
            ->assertDontSee('Pagination Player 26')
            ->assertSee('page=2', false)
            ->assertSee('q=Pagination', false)
            ->assertSee('team='.$team->id, false);

        $this->get('/staff/players?'.$query.'&page=2')
            ->assertOk()
            ->assertSee('Pagination Player 26')
            ->assertDontSee('Pagination Player 01');
    }

    public function test_guest_can_open_create_page_with_all_player_fields(): void
    {
        $this->get('/staff/players/create')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('إضافة لاعب')
            ->assertSee('اسم اللاعب')
            ->assertSee('هاتف اللاعب')
            ->assertSee('هاتف ولي الأمر')
            ->assertSee('هاتف ولي الأمر 2')
            ->assertSee('الحالة')
            ->assertSee('الفريق')
            ->assertSee('المجموعة التدريبية')
            ->assertSee('name="training_group_id"', false)
            ->assertSee('type="tel"', false);
    }

    public function test_guest_can_create_player_with_all_data_and_current_month_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Creation Team');
        $group = $this->createGroup($team, 'Creation Group');

        $this->post('/staff/players', [
            'full_name' => 'New Complete Player',
            'phone' => '01012345678',
            'guardian_phone' => '01098765432',
            'guardian_phone_2' => '01111111111',
            'status' => PlayerStatus::Active->value,
            'team_id' => $team->id,
            'training_group_id' => $group->id,
        ])
            ->assertRedirect(route('staff.players.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'تم إضافة اللاعب بنجاح.');

        $player = Player::query()->sole();

        $this->assertStringStartsWith('P-', $player->code);
        $this->assertSame('New Complete Player', $player->full_name);
        $this->assertSame('01012345678', $player->phone);
        $this->assertSame('01098765432', $player->guardian_phone);
        $this->assertSame('01111111111', $player->guardian_phone_2);
        $this->assertSame(PlayerStatus::Active, $player->status);
        $this->assertSame($group->id, $player->training_group_id);

        $subscription = Subscription::query()->sole();

        $this->assertSame($player->id, $subscription->player_id);
        $this->assertSame($group->id, $subscription->training_group_id);
        $this->assertSame(2026, $subscription->year);
        $this->assertSame(12, $subscription->month);
        $this->assertSame('500.00', $subscription->required_amount);
        $this->assertSame('0.00', $subscription->paid_amount);
        $this->assertSame('0.00', $subscription->discount_amount);
        $this->assertSame('500.00', $subscription->arrears_amount);

        $this->get('/staff/players')
            ->assertOk()
            ->assertSee('New Complete Player')
            ->assertSee('Creation Team');
    }

    public function test_guest_can_create_suspended_player_without_a_subscription(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Suspended Team');
        $group = $this->createGroup($team, 'Suspended Group');

        $this->post('/staff/players', [
            'full_name' => 'Suspended Player',
            'guardian_phone' => '01098765432',
            'status' => PlayerStatus::Suspended->value,
            'team_id' => $team->id,
            'training_group_id' => $group->id,
        ])
            ->assertRedirect(route('staff.players.index'))
            ->assertSessionHasNoErrors();

        $player = Player::query()->sole();

        $this->assertSame(PlayerStatus::Suspended, $player->status);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_guest_can_create_player_without_team_or_group(): void
    {
        $this->post('/staff/players', [
            'full_name' => 'No Group Player',
            'guardian_phone' => '01044444444',
            'status' => PlayerStatus::Active->value,
        ])
            ->assertRedirect(route('staff.players.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'تم إضافة اللاعب بنجاح.');

        $player = Player::query()->sole();

        $this->assertSame('No Group Player', $player->full_name);
        $this->assertSame(PlayerStatus::Active, $player->status);
        $this->assertNull($player->training_group_id);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_create_player_validates_required_fields_status_and_team_group_pairing(): void
    {
        $firstTeam = $this->createTeam('Validation Team One');
        $secondTeam = $this->createTeam('Validation Team Two');
        $firstGroup = $this->createGroup($firstTeam);
        $secondGroup = $this->createGroup($secondTeam);

        $this->post('/staff/players', [
            'full_name' => '',
            'guardian_phone' => '',
            'status' => PlayerStatus::Active->value,
        ])->assertSessionHasErrors(['full_name', 'guardian_phone']);

        $this->post('/staff/players', [
            'full_name' => 'Mismatched Player',
            'guardian_phone' => '01055555555',
            'status' => PlayerStatus::Active->value,
            'team_id' => $firstTeam->id,
            'training_group_id' => $secondGroup->id,
        ])->assertSessionHasErrors('training_group_id');

        $this->post('/staff/players', [
            'full_name' => 'Team Without Group',
            'guardian_phone' => '01055555555',
            'status' => PlayerStatus::Active->value,
            'team_id' => $firstTeam->id,
        ])->assertSessionHasErrors('training_group_id');

        $this->post('/staff/players', [
            'full_name' => 'Group Without Team',
            'guardian_phone' => '01055555555',
            'status' => PlayerStatus::Active->value,
            'training_group_id' => $firstGroup->id,
        ])->assertSessionHasErrors('team_id');

        $this->post('/staff/players', [
            'full_name' => 'Invalid Status Player',
            'guardian_phone' => '01055555555',
            'status' => 'invalid-status',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseCount('players', 0);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_guest_can_open_edit_page_with_only_name_and_guardian_phone_fields(): void
    {
        $team = $this->createTeam('Edit Team');
        $group = $this->createGroup($team);
        $player = $this->createPlayer($group, 'Player Before Edit', '01012121212');

        $this->get('/staff/players/'.$player->id.'/edit')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('تعديل بيانات اللاعب')
            ->assertSee('Player Before Edit')
            ->assertSee('01012121212')
            ->assertSee('حفظ التعديلات')
            ->assertSee('name="full_name"', false)
            ->assertSee('name="guardian_phone"', false)
            ->assertDontSee('name="phone"', false)
            ->assertDontSee('name="guardian_phone_2"', false)
            ->assertDontSee('name="status"', false)
            ->assertDontSee('name="training_group_id"', false)
            ->assertDontSee('name="team_id"', false);
    }

    public function test_guest_can_update_only_name_and_guardian_phone(): void
    {
        $team = $this->createTeam('Edit Team');
        $group = $this->createGroup($team);
        $player = $this->createPlayer($group, 'Player Before Edit', '01012121212');
        $player->update([
            'phone' => '01000000001',
            'guardian_phone_2' => '01000000002',
            'status' => PlayerStatus::Suspended,
        ]);
        $originalCode = $player->code;

        $this->put('/staff/players/'.$player->id, [
            'full_name' => 'Player After Edit',
            'guardian_phone' => '01099999999',
            'phone' => '01077777777',
            'guardian_phone_2' => '01088888888',
            'status' => PlayerStatus::Expired->value,
            'team_id' => null,
            'training_group_id' => null,
            'code' => 'HACKED',
        ])
            ->assertRedirect(route('staff.players.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'تم تحديث بيانات اللاعب بنجاح.');

        $player->refresh();

        $this->assertSame('Player After Edit', $player->full_name);
        $this->assertSame('01099999999', $player->guardian_phone);
        $this->assertSame('01000000001', $player->phone);
        $this->assertSame('01000000002', $player->guardian_phone_2);
        $this->assertSame(PlayerStatus::Suspended, $player->status);
        $this->assertSame($group->id, $player->training_group_id);
        $this->assertSame($originalCode, $player->code);
    }

    public function test_update_player_validates_name_and_guardian_phone(): void
    {
        $team = $this->createTeam('Edit Validation Team');
        $group = $this->createGroup($team);
        $player = $this->createPlayer($group, 'Original Name', '01012121212');

        $this->from('/staff/players/'.$player->id.'/edit')
            ->put('/staff/players/'.$player->id, [
                'full_name' => '',
                'guardian_phone' => '',
            ])
            ->assertRedirect('/staff/players/'.$player->id.'/edit')
            ->assertSessionHasErrors(['full_name', 'guardian_phone']);

        $this->from('/staff/players/'.$player->id.'/edit')
            ->put('/staff/players/'.$player->id, [
                'full_name' => str_repeat('a', 256),
                'guardian_phone' => str_repeat('1', 21),
            ])
            ->assertRedirect('/staff/players/'.$player->id.'/edit')
            ->assertSessionHasErrors(['full_name', 'guardian_phone']);

        $player->refresh();

        $this->assertSame('Original Name', $player->full_name);
        $this->assertSame('01012121212', $player->guardian_phone);
    }

    private function createTeam(string $name): Team
    {
        return Team::create([
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function createGroup(Team $team, string $name = 'Group'): TrainingGroup
    {
        return TrainingGroup::create([
            'team_id' => $team->id,
            'name' => $name,
            'default_fee' => 500,
        ]);
    }

    private function createPlayer(
        TrainingGroup $group,
        string $name,
        string $guardianPhone = '01000000000',
        PlayerStatus $status = PlayerStatus::Active,
    ): Player {
        return Player::create([
            'full_name' => $name,
            'guardian_phone' => $guardianPhone,
            'training_group_id' => $group->id,
            'status' => $status,
        ]);
    }

    private function createSubscription(
        Player $player,
        int $year,
        int $month,
        string|float|int $required,
        string|float|int $paid,
        string|float|int $discount = 0,
    ): Subscription {
        $arrears = bcsub(bcsub((string) $required, (string) $paid, 2), (string) $discount, 2);

        return Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $player->training_group_id,
            'year' => $year,
            'month' => $month,
            'required_amount' => $required,
            'paid_amount' => $paid,
            'discount_amount' => $discount,
            'arrears_amount' => $arrears,
        ]);
    }
}
