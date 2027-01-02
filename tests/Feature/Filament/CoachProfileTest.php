<?php

namespace Tests\Feature\Filament;

use App\Enums\CoachRole;
use App\Enums\UserRole;
use App\Filament\Resources\StaffResource\Pages\CreateStaff;
use App\Filament\Resources\StaffResource\Pages\EditStaff;
use App\Filament\Resources\StaffResource\Pages\ListStaff;
use App\Filament\Resources\StaffResource\Pages\ViewStaff;
use App\Models\JobGrade;
use App\Models\Staff;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CoachProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_coach_profile_page_shows_all_available_data(): void
    {
        Storage::fake('uploads');

        $team = Team::create([
            'name' => 'فريق الناشئين',
            'description' => 'فريق الفئة السنية الأولى',
            'is_active' => true,
        ]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة الصباح',
            'default_fee' => 500,
        ]);
        $grade = $this->grade(CoachRole::Trainer);

        Storage::disk('uploads')->put('staff-photos/coach.jpg', 'fake-image');

        $coach = Staff::create([
            'name' => 'أحمد المدرب',
            'photo' => 'staff-photos/coach.jpg',
            'phone' => '01000000000',
            'phone_2' => '01100000000',
            'address' => 'القاهرة - مدينة نصر',
            'job_grade_id' => $grade->id,
            'base_salary' => 5000,
            'is_active' => true,
        ]);

        $coach->teams()->attach($team);
        $coach->coachedGroups()->attach($group);

        $this->get("/admin/staff/{$coach->id}")
            ->assertOk()
            ->assertSee('الملف الشخصي')
            ->assertSee('أحمد المدرب')
            ->assertSee(CoachRole::Trainer->getLabel())
            ->assertSee($grade->title)
            ->assertSee('01000000000')
            ->assertSee('01100000000')
            ->assertSee('القاهرة - مدينة نصر')
            ->assertSee('5,000.00')
            ->assertSee('فريق الناشئين')
            ->assertSee('فريق الفئة السنية الأولى')
            ->assertSee('مجموعة الصباح')
            ->assertSee(Storage::disk('uploads')->url('staff-photos/coach.jpg'), false);
    }

    public function test_assistant_coach_profile_page_is_accessible(): void
    {
        $grade = $this->grade(CoachRole::Assistant);
        $assistant = Staff::create([
            'name' => 'سارة المساعدة',
            'job_grade_id' => $grade->id,
            'base_salary' => 3000,
            'is_active' => true,
        ]);

        $this->get("/admin/staff/{$assistant->id}")
            ->assertOk()
            ->assertSee('سارة المساعدة')
            ->assertSee(CoachRole::Assistant->getLabel());
    }

    public function test_non_coach_employee_profile_page_is_not_found(): void
    {
        $grade = JobGrade::create([
            'title' => 'موظف إداري',
            'default_base_salary' => 3000,
        ]);
        $employee = Staff::create([
            'name' => 'موظف إداري',
            'job_grade_id' => $grade->id,
            'base_salary' => 3000,
            'is_active' => true,
        ]);

        $this->get("/admin/staff/{$employee->id}")->assertNotFound();
    }

    public function test_sparse_coach_profile_hides_missing_data_and_returns_null(): void
    {
        $grade = $this->grade(CoachRole::Trainer);
        $coach = Staff::create([
            'name' => 'مدرب بدون بيانات إضافية',
            'job_grade_id' => $grade->id,
            'base_salary' => 0,
            'is_active' => true,
        ]);

        $this->assertNull($coach->photoUrl());

        $this->get("/admin/staff/{$coach->id}")
            ->assertOk()
            ->assertSee('مدرب بدون بيانات إضافية')
            ->assertDontSee('بيانات التواصل')
            ->assertDontSee('الفرق المعينة')
            ->assertDontSee('المجموعات التدريبية')
            ->assertDontSee('الراتب الأساسي');

        $profile = Livewire::test(ViewStaff::class, ['record' => $coach->getRouteKey()])
            ->instance()
            ->getProfile();

        $this->assertSame('مدرب بدون بيانات إضافية', $profile['name']);
        $this->assertSame(CoachRole::Trainer->getLabel(), $profile['role']);
        $this->assertSame($grade->title, $profile['job_grade']);
        $this->assertNull($profile['photo']);
        $this->assertNull($profile['phone']);
        $this->assertNull($profile['phone_2']);
        $this->assertNull($profile['address']);
        $this->assertNull($profile['base_salary']);
        $this->assertNull($profile['teams']);
        $this->assertNull($profile['groups']);
    }

    public function test_profile_actions_are_visible_only_for_coaches(): void
    {
        $trainerGrade = $this->grade(CoachRole::Trainer);
        $employeeGrade = JobGrade::create([
            'title' => 'موظف إداري',
            'default_base_salary' => 3000,
        ]);

        $coach = Staff::create([
            'name' => 'أحمد المدرب',
            'job_grade_id' => $trainerGrade->id,
            'base_salary' => 5000,
            'is_active' => true,
        ]);
        $employee = Staff::create([
            'name' => 'موظف إداري',
            'job_grade_id' => $employeeGrade->id,
            'base_salary' => 3000,
            'is_active' => true,
        ]);

        Livewire::test(ListStaff::class)
            ->assertTableActionVisible('view_profile', $coach)
            ->assertTableActionHidden('view_profile', $employee);

        Livewire::test(EditStaff::class, ['record' => $coach->getRouteKey()])
            ->assertActionVisible('view_profile');

        Livewire::test(EditStaff::class, ['record' => $employee->getRouteKey()])
            ->assertActionHidden('view_profile');
    }

    public function test_photo_and_address_can_be_saved_from_the_staff_form(): void
    {
        Storage::fake('uploads');

        $grade = $this->grade(CoachRole::Trainer);

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'مدرب بصورة',
                'phone' => '01000000000',
                'job_grade_id' => $grade->id,
                'base_salary' => 1200,
                'is_active' => true,
                'address' => 'الإسكندرية - سموحة',
                'photo' => UploadedFile::fake()->image('coach.jpg'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $staff = Staff::query()->where('name', 'مدرب بصورة')->sole();

        $this->assertSame('الإسكندرية - سموحة', $staff->address);
        $this->assertNotNull($staff->photo);
        Storage::disk('uploads')->assertExists($staff->photo);
    }

    private function grade(CoachRole $role): JobGrade
    {
        return JobGrade::create([
            'title' => $role === CoachRole::Trainer ? 'مدرب' : 'مدرب مساعد',
            'default_base_salary' => 1200,
            'coach_role' => $role,
        ]);
    }
}
