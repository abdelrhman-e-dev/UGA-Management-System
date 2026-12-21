<?php

namespace Tests\Feature\Filament;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\RevenueType;
use App\Enums\UserRole;
use App\Filament\Pages\DailyEntry;
use App\Models\Expense;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DailyEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_daily_entry_page_renders(): void
    {
        $this->get('/admin/daily-entry')
            ->assertOk()
            ->assertSee('السجل اليومي')
            ->assertSee('إجمالي الدخل')
            ->assertSee('إجمالي المصروفات')
            ->assertSee('صافي الشهر')
            ->assertSee('إضافة إيراد')
            ->assertSee('إضافة مصروف')
            ->assertSee('تفصيل الدخل')
            ->assertSee('تفصيل المصروفات')
            ->assertSee('اشتراكات كاش')
            ->assertSee('اشتراكات إنستاباي')
            ->assertSee('برايفيت')
            ->assertSee('الكافتيريا')
            ->assertSee('رواتب')
            ->assertSee('صافي اليوم');
    }

    public function test_it_records_income_from_the_header_action(): void
    {
        Livewire::test(DailyEntry::class)
            ->callAction('addIncome', data: [
                'type' => RevenueType::Cafeteria->value,
                'amount' => 150,
                'payment_method' => PaymentMethod::InstaPay->value,
                'revenue_date' => '2026-12-05',
            ])
            ->assertHasNoActionErrors();

        $revenue = Revenue::query()->sole();

        $this->assertSame(RevenueType::Cafeteria, $revenue->type);
        $this->assertSame(PaymentMethod::InstaPay, $revenue->payment_method);
        $this->assertSame('150.00', $revenue->amount);
        $this->assertSame('2026-12-05', $revenue->revenue_date->toDateString());
    }

    public function test_it_records_expense_from_the_header_action(): void
    {
        Livewire::test(DailyEntry::class)
            ->callAction('addExpense', data: [
                'category' => ExpenseCategory::AcademyOps->value,
                'amount' => 75,
                'expense_date' => '2026-12-05',
                'target_year' => 2026,
                'target_month' => 12,
            ])
            ->assertHasNoActionErrors();

        $expense = Expense::query()->sole();

        $this->assertSame(ExpenseCategory::AcademyOps, $expense->category);
        $this->assertSame(PaymentMethod::Cash, $expense->payment_method);
        $this->assertSame('75.00', $expense->amount);
        $this->assertSame('2026-12-05', $expense->expense_date->toDateString());
        $this->assertSame(2026, $expense->target_year);
        $this->assertSame(12, $expense->target_month);
    }

    public function test_it_records_private_coach_expense_from_the_header_action(): void
    {
        $staff = Staff::create([
            'name' => 'مدرب أحمد',
            'base_salary' => 5000,
            'is_active' => true,
        ]);

        Livewire::test(DailyEntry::class)
            ->callAction('addExpense', data: [
                'category' => ExpenseCategory::Private->value,
                'amount' => 125,
                'expense_date' => '2026-12-05',
                'target_year' => 2026,
                'target_month' => 12,
                'staff_id' => $staff->id,
            ])
            ->assertHasNoActionErrors();

        $expense = Expense::query()->sole();

        $this->assertSame(ExpenseCategory::Private, $expense->category);
        $this->assertSame('125.00', $expense->amount);
        $this->assertSame($staff->id, $expense->staff_id);
    }
}
