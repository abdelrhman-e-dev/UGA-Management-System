<?php

namespace Tests\Feature\Filament;

use App\Enums\CoachRole;
use App\Enums\UserRole;
use App\Filament\Resources\StaffResource\Pages\CreateStaff;
use App\Filament\Resources\StaffResource\Pages\EditStaff;
use App\Filament\Resources\StaffResource\Pages\ListStaff;
use App\Models\JobGrade;
use App\Models\Staff;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_staff_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);
        $staff = Staff::create([
            'name' => 'أحمد المدرب',
            'phone' => '01000000000',
            'job_grade_id' => $grade->id,
            'team_id' => $team->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);

        $this->get('/admin/staff')
            ->assertOk()
            ->assertSee('أحمد المدرب')
            ->assertSee('01000000000')
            ->assertSee('نشط');
        $this->get('/admin/staff/create')
            ->assertOk()
            ->assertSee('اسم الموظف')
            ->assertSee('استبعاد من كشوف المرتبات');
        $this->get("/admin/staff/{$staff->id}/edit")
            ->assertOk()
            ->assertSee('الراتب الأساسي');
    }

    public function test_creating_trainer_syncs_teams_and_groups(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'أحمد المدرب',
                'phone' => '01000000000',
                'job_grade_id' => $grade->id,
                'team_ids' => [$team->id],
                'group_ids' => [$group->id],
                'base_salary' => 1200,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/staff');

        $staff = Staff::query()->where('name', 'أحمد المدرب')->sole();

        $this->assertSame(CoachRole::Trainer, $staff->coachRole());
        $this->assertDatabaseHas('staff_team', ['staff_id' => $staff->id, 'team_id' => $team->id]);
        $this->assertDatabaseHas('staff_training_group', [
            'staff_id' => $staff->id,
            'training_group_id' => $group->id,
        ]);
    }

    public function test_creating_assistant_syncs_teams_and_groups(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);
        $grade = JobGrade::create([
            'title' => 'مدرب مساعد',
            'default_base_salary' => 800,
            'coach_role' => CoachRole::Assistant,
        ]);

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'سارة المساعدة',
                'phone' => '01100000000',
                'job_grade_id' => $grade->id,
                'team_ids' => [$team->id],
                'group_ids' => [$group->id],
                'base_salary' => 800,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $staff = Staff::query()->where('name', 'سارة المساعدة')->sole();

        $this->assertSame(CoachRole::Assistant, $staff->coachRole());
        $this->assertDatabaseHas('staff_team', ['staff_id' => $staff->id, 'team_id' => $team->id]);
        $this->assertDatabaseHas('staff_training_group', [
            'staff_id' => $staff->id,
            'training_group_id' => $group->id,
        ]);
    }

    public function test_trainer_can_be_created_without_a_team_for_bootstrap(): void
    {
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'مدرب جديد',
                'phone' => '01000000000',
                'job_grade_id' => $grade->id,
                'base_salary' => 1200,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $trainer = Staff::query()->where('name', 'مدرب جديد')->sole();

        $this->assertSame(CoachRole::Trainer, $trainer->coachRole());
        $this->assertDatabaseHas('staff', [
            'id' => $trainer->id,
            'job_grade_id' => $grade->id,
        ]);
    }

    public function test_excluding_a_staff_member_from_payroll_can_be_saved_from_the_form(): void
    {
        $grade = JobGrade::create([
            'title' => 'موظف إداري',
            'default_base_salary' => 3000,
        ]);

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'موظف مستبعد',
                'phone' => '01200000000',
                'job_grade_id' => $grade->id,
                'base_salary' => 3000,
                'is_active' => true,
                'exclude_from_payroll' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $staff = Staff::query()->where('name', 'موظف مستبعد')->sole();

        $this->assertTrue($staff->exclude_from_payroll);
    }

    public function test_last_trainer_of_a_team_cannot_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);
        $trainer = Staff::create([
            'name' => 'مدرب الفريق',
            'phone' => '01000000000',
            'job_grade_id' => $grade->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);
        $team->coaches()->attach($trainer);

        Livewire::test(ListStaff::class)
            ->callTableAction('delete', $trainer)
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('staff', ['id' => $trainer->id]);
    }

    public function test_trainer_cannot_be_saved_without_a_team_on_edit(): void
    {
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);
        $trainer = Staff::create([
            'name' => 'مدرب بلا فريق',
            'phone' => '01000000000',
            'job_grade_id' => $grade->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);

        Livewire::test(EditStaff::class, ['record' => $trainer->getRouteKey()])
            ->call('save')
            ->assertHasFormErrors(['team_ids']);
    }
}
