<?php

namespace Tests\Feature\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PayrollStatus;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Revenue;
use App\Models\Staff;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_items_for_active_staff_only(): void
    {
        $ahmed = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        Staff::create(['name' => 'سارة', 'base_salary' => 3000, 'is_active' => true]);
        $inactive = Staff::create(['name' => 'غير نشط', 'base_salary' => 2000, 'is_active' => false]);

        $payroll = (new PayrollService)->generate(2026, 12);

        $this->assertSame(PayrollStatus::Draft, $payroll->status);
        $this->assertSame(2026, $payroll->year);
        $this->assertSame(12, $payroll->month);
        $this->assertCount(2, $payroll->items);
        $this->assertDatabaseCount('payroll_items', 2);

        $item = $payroll->items->firstWhere('staff_id', $ahmed->id);

        $this->assertNotNull($item);
        $this->assertSame('5000.00', $item->base_salary);
        $this->assertSame('5000.00', $item->net_salary);
        $this->assertSame(31, $item->month_days);
        $this->assertSame(31, $item->attended_days);
        $this->assertSame(0, $item->absence_days);

        $this->assertNull($payroll->items->firstWhere('staff_id', $inactive->id));
    }

    public function test_it_is_idempotent_and_preserves_existing_items(): void
    {
        Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $first = $service->generate(2026, 12);
        $item = $first->items->first();
        $item->update(['bonus' => 250, 'net_salary' => 5250]);

        $second = $service->generate(2026, 12);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('payrolls', 1);
        $this->assertDatabaseCount('payroll_items', 1);

        $item->refresh();
        $this->assertSame('250.00', $item->bonus);
        $this->assertSame('5250.00', $item->net_salary);
    }

    public function test_it_does_not_add_items_to_an_approved_payroll(): void
    {
        Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = Payroll::create([
            'year' => 2026,
            'month' => 12,
            'status' => PayrollStatus::Approved,
        ]);

        (new PayrollService)->generate(2026, 12);

        $this->assertSame(PayrollStatus::Approved, $payroll->refresh()->status);
        $this->assertDatabaseCount('payroll_items', 0);
    }

    public function test_it_calculates_absence_days_and_deduction(): void
    {
        $service = new PayrollService;

        $this->assertSame(2, $service->absenceDays(30, 28));
        $this->assertSame(0, $service->absenceDays(30, 32));

        $this->assertSame(200.0, $service->absenceDeduction(3000, 30, 2));
        $this->assertSame(161.29, $service->absenceDeduction(5000, 31, 1));
        $this->assertSame(0.0, $service->absenceDeduction(5000, 0, 2));
    }

    public function test_it_calculates_net_salary_from_components(): void
    {
        $net = (new PayrollService)->netSalary([
            'base_salary' => 5000,
            'bonus' => 250,
            'other_additions' => 100,
            'advances' => 200,
            'cafeteria_deduction' => 50,
            'absence_deduction' => 161.29,
            'other_deductions' => 25,
        ]);

        $this->assertSame(4913.71, $net);
    }

    public function test_it_recalculates_a_payroll_item(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 3000, 'is_active' => true]);

        $payroll = Payroll::create([
            'year' => 2026,
            'month' => 12,
            'status' => PayrollStatus::Draft,
        ]);

        $item = $payroll->items()->create([
            'staff_id' => $staff->id,
            'base_salary' => 3000,
            'bonus' => 100,
            'other_additions' => 50,
            'advances' => 100,
            'cafeteria_deduction' => 20,
            'month_days' => 30,
            'attended_days' => 28,
            'absence_days' => 2,
            'absence_deduction' => 0,
            'other_deductions' => 10,
            'net_salary' => 0,
        ]);

        $item = (new PayrollService)->recalculateItem($item);

        $this->assertSame('200.00', $item->absence_deduction);
        $this->assertSame('2820.00', $item->net_salary);
        $this->assertSame('200.00', $item->fresh()->absence_deduction);
        $this->assertSame('2820.00', $item->fresh()->net_salary);
    }

    public function test_it_approves_a_payroll_and_posts_salaries_and_cafeteria_income(): void
    {
        $ahmed = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        Staff::create(['name' => 'سارة', 'base_salary' => 3000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);

        $payroll->items->firstWhere('staff_id', $ahmed->id)->update([
            'cafeteria_deduction' => 200,
            'net_salary' => 4800,
        ]);

        $payroll = (new PayrollService)->approve($payroll);

        $this->assertSame(PayrollStatus::Approved, $payroll->status);
        $this->assertNotNull($payroll->approved_at);
        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);

        $expense = Expense::first();

        $this->assertSame(ExpenseCategory::Salaries, $expense->category);
        $this->assertSame('7800.00', $expense->amount);
        $this->assertSame($payroll->id, $expense->payroll_id);
        $this->assertSame('2026-12-31', $expense->expense_date->toDateString());
        $this->assertSame(2026, $expense->target_year);
        $this->assertSame(12, $expense->target_month);
        $this->assertStringContainsString('رواتب ديسمبر 2026', $expense->description);

        $revenue = Revenue::first();

        $this->assertSame(RevenueType::Cafeteria, $revenue->type);
        $this->assertSame('200.00', $revenue->amount);
        $this->assertSame('2026-12-31', $revenue->revenue_date->toDateString());
        $this->assertStringContainsString('مسحوبات الكافيتريا', $revenue->notes);
    }

    public function test_approving_twice_does_not_duplicate_expense_or_cafeteria_income(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);

        $payroll->items->firstWhere('staff_id', $staff->id)->update([
            'cafeteria_deduction' => 100,
            'net_salary' => 4900,
        ]);

        $service = new PayrollService;
        $service->approve($payroll);
        $service->approve($payroll->refresh());

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);
        $this->assertSame('4900.00', Expense::first()->amount);
        $this->assertSame('100.00', Revenue::first()->amount);
    }

    public function test_it_does_not_post_cafeteria_income_without_deductions(): void
    {
        Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);

        (new PayrollService)->approve($payroll);

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 0);
    }

    public function test_editing_an_approved_payroll_item_updates_the_linked_postings(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $item = $payroll->items()->firstWhere('staff_id', $staff->id);

        $item->update([
            'cafeteria_deduction' => 200,
            'net_salary' => 4800,
        ]);

        $payroll = $service->approve($payroll);
        $approvedAt = $payroll->approved_at?->toDateTimeString();

        $item->refresh()->update([
            'cafeteria_deduction' => 300,
            'net_salary' => 4700,
        ]);

        $service->syncApprovedPostings($payroll);

        $payroll->refresh();

        $this->assertSame(PayrollStatus::Approved, $payroll->status);
        $this->assertSame($approvedAt, $payroll->approved_at?->toDateTimeString());
        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);
        $this->assertSame('4700.00', Expense::sole()->amount);
        $this->assertSame('300.00', Revenue::sole()->amount);
        $this->assertSame($payroll->id, Revenue::sole()->payroll_id);
    }

    public function test_editing_an_approved_payroll_adds_cafeteria_income_when_needed(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $item = $payroll->items()->firstWhere('staff_id', $staff->id);

        $service->approve($payroll);

        $this->assertDatabaseCount('revenues', 0);

        $item->update([
            'cafeteria_deduction' => 100,
            'net_salary' => 4900,
        ]);

        $service->syncApprovedPostings($payroll);

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);
        $this->assertSame('4900.00', Expense::sole()->amount);
        $this->assertSame('100.00', Revenue::sole()->amount);
        $this->assertSame($payroll->id, Revenue::sole()->payroll_id);
    }

    public function test_editing_an_approved_payroll_removes_cafeteria_income_when_the_deduction_becomes_zero(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $item = $payroll->items()->firstWhere('staff_id', $staff->id);

        $item->update([
            'cafeteria_deduction' => 100,
            'net_salary' => 4900,
        ]);

        $service->approve($payroll);

        $item->refresh()->update([
            'cafeteria_deduction' => 0,
            'net_salary' => 5000,
        ]);

        $service->syncApprovedPostings($payroll);

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 0);
        $this->assertSame('5000.00', Expense::sole()->amount);
    }

    public function test_deleting_an_item_from_an_approved_payroll_recalculates_postings(): void
    {
        $ahmed = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        $sara = Staff::create(['name' => 'سارة', 'base_salary' => 3000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);

        $payroll->items()->firstWhere('staff_id', $ahmed->id)->update([
            'cafeteria_deduction' => 100,
            'net_salary' => 4900,
        ]);
        $payroll->items()->firstWhere('staff_id', $sara->id)->update([
            'cafeteria_deduction' => 50,
            'net_salary' => 2950,
        ]);

        $service->approve($payroll);

        $payroll->items()->firstWhere('staff_id', $ahmed->id)->delete();

        $service->syncApprovedPostings($payroll);

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);
        $this->assertSame('2950.00', Expense::sole()->amount);
        $this->assertSame('50.00', Revenue::sole()->amount);
    }

    public function test_it_adopts_a_legacy_unlinked_cafeteria_revenue_when_editing(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $item = $payroll->items()->firstWhere('staff_id', $staff->id);

        $item->update([
            'cafeteria_deduction' => 100,
            'net_salary' => 4900,
        ]);

        $service->approve($payroll);

        Revenue::query()->update(['payroll_id' => null]);

        $item->refresh()->update([
            'cafeteria_deduction' => 200,
            'net_salary' => 4800,
        ]);

        $service->syncApprovedPostings($payroll);

        $this->assertDatabaseCount('revenues', 1);
        $this->assertSame('200.00', Revenue::sole()->amount);
        $this->assertSame($payroll->id, Revenue::sole()->payroll_id);
    }
}
