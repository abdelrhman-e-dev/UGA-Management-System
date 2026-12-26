<?php

namespace Tests\Feature\Filament;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use App\Models\Expense;
use App\Models\Staff;
use App\Models\User;
use App\Services\PayrollService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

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

        $expense->refresh();

        $this->assertSame(PaymentMethod::Cash, $expense->payment_method);

        $this->get('/admin/expenses')
            ->assertOk()
            ->assertSee('سلف وعهد')
            ->assertSee('عهدة تدريب');
        $this->get('/admin/expenses/create')
            ->assertOk()
            ->assertSee('النوع')
            ->assertSee('شهر الاحتساب')
            ->assertDontSee('رواتب');
        $this->get("/admin/expenses/{$expense->id}/edit")
            ->assertOk()
            ->assertSee('الوصف');
    }

    public function test_manual_expense_options_exclude_salaries_and_use_display_order(): void
    {
        $this->assertSame([
            ExpenseCategory::AcademyOps->value,
            ExpenseCategory::Cafeteria->value,
            ExpenseCategory::Utilities->value,
            ExpenseCategory::Private->value,
            ExpenseCategory::Advances->value,
            ExpenseCategory::Other->value,
        ], array_keys(ExpenseCategory::manualOptions()));
    }

    public function test_private_expense_can_be_created_with_a_coach(): void
    {
        $staff = Staff::create([
            'name' => 'مدرب أحمد',
            'base_salary' => 5000,
            'is_active' => true,
        ]);

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'category' => ExpenseCategory::Private->value,
            ])
            ->assertFormFieldIsVisible('staff_id')
            ->fillForm([
                'amount' => 300,
                'payment_method' => PaymentMethod::InstaPay->value,
                'expense_date' => '2026-12-05',
                'target_year' => 2026,
                'target_month' => 12,
                'staff_id' => $staff->id,
                'description' => 'نصيب المدرب من حصة برايفيت',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $expense = Expense::query()->sole();

        $this->assertSame(ExpenseCategory::Private, $expense->category);
        $this->assertSame(PaymentMethod::InstaPay, $expense->payment_method);
        $this->assertSame('300.00', $expense->amount);
        $this->assertSame(2026, $expense->target_year);
        $this->assertSame(12, $expense->target_month);
        $this->assertSame($staff->id, $expense->staff_id);
    }

    public function test_advance_expense_requires_an_employee_and_updates_the_draft_payroll(): void
    {
        $staff = Staff::create([
            'name' => 'مدرب أحمد',
            'base_salary' => 5000,
            'is_active' => true,
        ]);

        $payroll = (new PayrollService)->generate(2026, 12);

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'category' => ExpenseCategory::Advances->value,
            ])
            ->fillForm([
                'amount' => 300,
                'payment_method' => PaymentMethod::Cash->value,
                'expense_date' => '2026-12-05',
                'target_year' => 2026,
                'target_month' => 12,
                'description' => 'سلفة بدون موظف',
            ])
            ->call('create')
            ->assertHasFormErrors(['staff_id']);

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'category' => ExpenseCategory::Advances->value,
            ])
            ->fillForm([
                'amount' => 300,
                'payment_method' => PaymentMethod::Cash->value,
                'expense_date' => '2026-12-05',
                'target_year' => 2026,
                'target_month' => 12,
                'staff_id' => $staff->id,
                'description' => 'سلفة موظف',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = $payroll->items()->where('staff_id', $staff->id)->sole();

        $this->assertTrue($item->advances_auto);
        $this->assertSame('300.00', $item->advances);
        $this->assertSame('4700.00', $item->net_salary);
    }
}
