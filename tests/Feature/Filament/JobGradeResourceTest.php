<?php

namespace Tests\Feature\Filament;

use App\Enums\UserRole;
use App\Models\JobGrade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobGradeResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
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
