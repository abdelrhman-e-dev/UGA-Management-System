<?php

namespace Tests\Feature\Filament;

use App\Enums\ExpenseCategory;
use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_expense_pages_render(): void
    {
        $staff = Staff::create([
            'name' => 'مدرب أحمد',
            'base_salary' => 5000,
            'is_active' => true,
        ]);

        $expense = Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 250,
            'expense_date' => now()->toDateString(),
            'description' => 'عهدة تدريب',
            'staff_id' => $staff->id,
        ]);

        $this->get('/admin/expenses')
            ->assertOk()
            ->assertSee('سلف وعهد')
            ->assertSee('عهدة تدريب');
        $this->get('/admin/expenses/create')
            ->assertOk()
            ->assertSee('النوع')
            ->assertDontSee('رواتب');
        $this->get("/admin/expenses/{$expense->id}/edit")
            ->assertOk()
            ->assertSee('الوصف');
    }
}
