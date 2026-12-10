<?php

namespace Tests\Feature\Filament;

use App\Enums\UserRole;
use App\Models\JobGrade;
use App\Models\Staff;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_staff_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);
        $grade = JobGrade::create([
            'title' => 'مدرب',
            'default_base_salary' => 1200,
        ]);
        $staff = Staff::create([
            'name' => 'أحمد المدرب',
            'job_grade_id' => $grade->id,
            'team_id' => $team->id,
            'base_salary' => 1200,
            'is_active' => true,
        ]);

        $this->get('/admin/staff')
            ->assertOk()
            ->assertSee('أحمد المدرب')
            ->assertSee('نشط');
        $this->get('/admin/staff/create')
            ->assertOk()
            ->assertSee('اسم الموظف');
        $this->get("/admin/staff/{$staff->id}/edit")
            ->assertOk()
            ->assertSee('الراتب الأساسي');
    }
}
