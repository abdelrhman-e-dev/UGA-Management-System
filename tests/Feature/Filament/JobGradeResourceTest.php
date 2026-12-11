<?php

namespace Tests\Feature\Filament;

use App\Enums\CoachRole;
use App\Enums\UserRole;
use App\Filament\Resources\JobGradeResource\Pages\CreateJobGrade;
use App\Filament\Resources\JobGradeResource\Pages\EditJobGrade;
use App\Filament\Resources\JobGradeResource\Pages\ListJobGrades;
use App\Models\JobGrade;
use App\Models\Staff;
use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobGradeResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_cafeteria_manager_job_grade_is_available(): void
    {
        $this->assertDatabaseHas('job_grades', [
            'title' => 'مدير كافيتريا',
            'default_base_salary' => 2000,
            'coach_role' => null,
        ]);
    }

    public function test_job_grade_can_define_a_coach_role(): void
    {
        Livewire::test(CreateJobGrade::class)
            ->fillForm([
                'title' => 'مدرب كاراتيه',
                'default_base_salary' => 1500,
                'coach_role' => CoachRole::Trainer->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('job_grades', [
            'title' => 'مدرب كاراتيه',
            'coach_role' => CoachRole::Trainer->value,
        ]);
    }

    public function test_job_grade_with_assigned_coaches_cannot_be_deleted(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);
        $trainer = Staff::create([
            'name' => 'أحمد المدرب',
            'phone' => '01000000000',
            'job_grade_id' => $grade->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);
        $team->coaches()->attach($trainer);

        Livewire::test(ListJobGrades::class)
            ->callTableAction('delete', $grade)
            ->assertNotified('تعذر الحذف');

        $this->assertDatabaseHas('job_grades', ['id' => $grade->id]);
    }

    public function test_changing_job_grade_role_to_employee_detaches_coach_assignments(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $grade = JobGrade::create([
            'title' => 'مدرب أول',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);
        $otherGrade = JobGrade::create([
            'title' => 'مدرب ثانٍ',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);
        $trainer = Staff::create([
            'name' => 'أحمد المدرب',
            'phone' => '01000000000',
            'job_grade_id' => $grade->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);
        $otherTrainer = Staff::create([
            'name' => 'محمد المدرب',
            'phone' => '01100000000',
            'job_grade_id' => $otherGrade->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);
        $team->coaches()->attach([$trainer->id, $otherTrainer->id]);

        Livewire::test(EditJobGrade::class, ['record' => $grade->getRouteKey()])
            ->fillForm(['coach_role' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseMissing('staff_team', [
            'staff_id' => $trainer->id,
            'team_id' => $team->id,
        ]);
        $this->assertDatabaseHas('staff_team', [
            'staff_id' => $otherTrainer->id,
            'team_id' => $team->id,
        ]);
        $this->assertNull($grade->fresh()->coach_role);
    }

    public function test_job_grade_role_cannot_change_if_it_would_leave_a_team_without_a_trainer(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
            'coach_role' => CoachRole::Trainer,
        ]);
        $trainer = Staff::create([
            'name' => 'أحمد المدرب',
            'phone' => '01000000000',
            'job_grade_id' => $grade->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);
        $team->coaches()->attach($trainer);

        Livewire::test(EditJobGrade::class, ['record' => $grade->getRouteKey()])
            ->fillForm(['coach_role' => ''])
            ->call('save')
            ->assertHasFormErrors(['coach_role']);

        $this->assertSame(CoachRole::Trainer, $grade->fresh()->coach_role);
    }

    public function test_job_grade_pages_render(): void
    {
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
        ]);

        $this->get('/admin/job-grades')
            ->assertOk()
            ->assertSee('مدرب');
        $this->get('/admin/job-grades/create')
            ->assertOk()
            ->assertSee('المسمى الوظيفي');
        $this->get("/admin/job-grades/{$grade->id}/edit")
            ->assertOk()
            ->assertSee('الراتب الأساسي الافتراضي');
    }
}
