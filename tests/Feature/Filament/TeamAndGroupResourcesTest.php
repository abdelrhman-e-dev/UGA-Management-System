<?php

namespace Tests\Feature\Filament;

use App\Enums\CoachRole;
use App\Enums\PlayerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\TeamResource\Pages\CreateTeam;
use App\Filament\Resources\TeamResource\Pages\EditTeam;
use App\Filament\Resources\TeamResource\Pages\ListTeams;
use App\Filament\Resources\TrainingGroupResource\Pages\CreateTrainingGroup;
use App\Filament\Resources\TrainingGroupResource\Pages\ListTrainingGroups;
use App\Models\JobGrade;
use App\Models\Player;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeamAndGroupResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_teams_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $this->get('/admin/teams')->assertOk()->assertSee($team->name);
        $this->get('/admin/teams/create')->assertOk();
    }

    public function test_training_groups_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
            'days' => ['sat', 'mon', 'wed'],
            'start_time' => '16:00',
            'end_time' => '18:00',
        ]);

        $this->get('/admin/training-groups')->assertOk()->assertSee('السبت');
        $this->get('/admin/training-groups/create')->assertOk();
    }

    public function test_creating_team_redirects_to_index(): void
    {
        $trainer = $this->createCoach('مدرب الفريق', CoachRole::Trainer);

        Livewire::test(CreateTeam::class)
            ->fillForm([
                'name' => 'فريق جديد',
                'trainer_ids' => [$trainer->id],
                'is_active' => true,
            ])
            ->call('create')
            ->assertRedirect('/admin/teams');

        $team = Team::query()->where('name', 'فريق جديد')->sole();

        $this->assertDatabaseHas('teams', ['name' => 'فريق جديد']);
        $this->assertDatabaseHas('staff_team', [
            'staff_id' => $trainer->id,
            'team_id' => $team->id,
        ]);
    }

    public function test_team_with_groups_cannot_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $this->createGroup($team);

        Livewire::test(ListTeams::class)
            ->callTableAction('delete', $team)
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('teams', ['id' => $team->id]);
    }

    public function test_team_edit_page_delete_is_blocked_when_groups_exist(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $this->createGroup($team);

        Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])
            ->callAction('delete')
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('teams', ['id' => $team->id]);
    }

    public function test_team_without_groups_can_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        Livewire::test(ListTeams::class)
            ->callTableAction('delete', $team);

        $this->assertDatabaseMissing('teams', ['id' => $team->id]);
    }

    public function test_team_with_staff_can_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $staff = Staff::create([
            'name' => 'مدرب',
            'team_id' => $team->id,
            'base_salary' => 1000,
            'is_active' => true,
        ]);

        Livewire::test(ListTeams::class)
            ->callTableAction('delete', $team);

        $this->assertDatabaseMissing('teams', ['id' => $team->id]);
        $this->assertDatabaseHas('staff', ['id' => $staff->id, 'team_id' => null]);
    }

    public function test_group_with_players_cannot_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $group = $this->createGroup($team);
        $this->createPlayer($group);

        Livewire::test(ListTrainingGroups::class)
            ->callTableAction('delete', $group)
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('training_groups', ['id' => $group->id]);
    }

    public function test_group_with_subscriptions_cannot_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $group = $this->createGroup($team);
        $player = $this->createPlayer();

        $this->createSubscription($player, $group);

        Livewire::test(ListTrainingGroups::class)
            ->callTableAction('delete', $group)
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('training_groups', ['id' => $group->id]);
    }

    public function test_group_without_children_can_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $group = $this->createGroup($team);

        Livewire::test(ListTrainingGroups::class)
            ->callTableAction('delete', $group);

        $this->assertDatabaseMissing('training_groups', ['id' => $group->id]);
    }

    public function test_bulk_delete_blocks_the_entire_batch_when_any_team_has_groups(): void
    {
        $safeTeam = Team::create(['name' => 'فريق آمن', 'is_active' => true]);
        $blockedTeam = Team::create(['name' => 'فريق مرتبط', 'is_active' => true]);
        $this->createGroup($blockedTeam);

        Livewire::test(ListTeams::class)
            ->callTableBulkAction('delete', [$safeTeam, $blockedTeam])
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('teams', ['id' => $safeTeam->id]);
        $this->assertDatabaseHas('teams', ['id' => $blockedTeam->id]);
    }

    public function test_team_requires_at_least_one_trainer(): void
    {
        Livewire::test(CreateTeam::class)
            ->fillForm([
                'name' => 'فريق بلا مدرب',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['trainer_ids']);
    }

    public function test_team_edit_syncs_trainers_and_assistants(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $trainer = $this->createCoach('أحمد المدرب', CoachRole::Trainer);
        $assistant = $this->createCoach('سارة المساعدة', CoachRole::Assistant);

        Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])
            ->fillForm([
                'trainer_ids' => [$trainer->id],
                'assistant_ids' => [$assistant->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('staff_team', ['staff_id' => $trainer->id, 'team_id' => $team->id]);
        $this->assertDatabaseHas('staff_team', ['staff_id' => $assistant->id, 'team_id' => $team->id]);
    }

    public function test_removing_a_trainers_only_team_is_blocked(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $trainer = $this->createCoach('أحمد المدرب', CoachRole::Trainer);
        $replacement = $this->createCoach('محمد المدرب', CoachRole::Trainer);
        $team->coaches()->attach($trainer);

        Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])
            ->fillForm([
                'trainer_ids' => [$replacement->id],
            ])
            ->call('save')
            ->assertHasFormErrors(['trainer_ids']);
    }

    public function test_group_can_have_multiple_coaches_from_its_team(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $trainer = $this->createCoach('أحمد المدرب', CoachRole::Trainer);
        $assistant = $this->createCoach('سارة المساعدة', CoachRole::Assistant);
        $team->coaches()->attach([$trainer->id, $assistant->id]);

        Livewire::test(CreateTrainingGroup::class)
            ->fillForm([
                'team_id' => $team->id,
                'name' => 'مجموعة أ',
                'default_fee' => 500,
                'coach_ids' => [$trainer->id, $assistant->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $group = TrainingGroup::query()->where('name', 'مجموعة أ')->sole();

        $this->assertDatabaseHas('staff_training_group', [
            'staff_id' => $trainer->id,
            'training_group_id' => $group->id,
        ]);
        $this->assertDatabaseHas('staff_training_group', [
            'staff_id' => $assistant->id,
            'training_group_id' => $group->id,
        ]);
    }

    public function test_group_coach_must_belong_to_group_team(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $otherTeam = Team::create(['name' => 'فريق آخر', 'is_active' => true]);
        $trainer = $this->createCoach('أحمد المدرب', CoachRole::Trainer);
        $otherTrainer = $this->createCoach('محمد المدرب', CoachRole::Trainer);
        $team->coaches()->attach($trainer);
        $otherTeam->coaches()->attach($otherTrainer);

        Livewire::test(CreateTrainingGroup::class)
            ->fillForm([
                'team_id' => $team->id,
                'name' => 'مجموعة أ',
                'default_fee' => 500,
                'coach_ids' => [$otherTrainer->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['coach_ids']);
    }

    public function test_team_with_only_coach_cannot_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $trainer = $this->createCoach('أحمد المدرب', CoachRole::Trainer);
        $team->coaches()->attach($trainer);

        Livewire::test(ListTeams::class)
            ->callTableAction('delete', $team)
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('teams', ['id' => $team->id]);
    }

    private function createCoach(string $name, CoachRole $role): Staff
    {
        $grade = JobGrade::updateOrCreate(
            ['title' => $role === CoachRole::Trainer ? 'مدرب' : 'مدرب مساعد'],
            [
                'default_base_salary' => 1000,
                'coach_role' => $role,
            ],
        );

        return Staff::create([
            'name' => $name,
            'phone' => '01000000000',
            'job_grade_id' => $grade->id,
            'base_salary' => 1000,
            'is_active' => true,
        ]);
    }

    private function createGroup(Team $team): TrainingGroup
    {
        return TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);
    }

    private function createPlayer(?TrainingGroup $group = null): Player
    {
        return Player::create([
            'full_name' => 'محمد أحمد',
            'training_group_id' => $group?->id,
            'status' => PlayerStatus::Active,
        ]);
    }

    private function createSubscription(Player $player, TrainingGroup $group): Subscription
    {
        return Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 500,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 500,
        ]);
    }
}
