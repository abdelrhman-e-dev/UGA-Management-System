<?php

namespace Tests\Feature\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PayrollStatus;
use App\Models\Expense;
use App\Models\Staff;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PayrollAdvanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_automatically_deducts_advance_expenses_for_the_target_month(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1200,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        $payroll = (new PayrollService)->generate(2026, 12);
        $item = $payroll->items()->where('staff_id', $staff->id)->sole();

        $this->assertTrue($item->advances_auto);
        $this->assertSame('1200.00', $item->advances);
        $this->assertSame('0.00', $item->advance_carry_in);
        $this->assertSame('0.00', $item->advance_carry_out);
        $this->assertSame('3800.00', $item->net_salary);
    }

    public function test_unpaid_advance_balance_is_carried_to_the_next_month(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 6000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        $service = new PayrollService;
        $december = $service->generate(2026, 12);
        $january = $service->generate(2027, 1);

        $decemberItem = $december->items()->where('staff_id', $staff->id)->sole();
        $januaryItem = $january->items()->where('staff_id', $staff->id)->sole();

        $this->assertSame('5000.00', $decemberItem->advances);
        $this->assertSame('1000.00', $decemberItem->advance_carry_out);
        $this->assertSame('0.00', $decemberItem->net_salary);

        $this->assertSame('1000.00', $januaryItem->advance_carry_in);
        $this->assertSame('1000.00', $januaryItem->advances);
        $this->assertSame('0.00', $januaryItem->advance_carry_out);
        $this->assertSame('4000.00', $januaryItem->net_salary);
    }

    public function test_changing_an_advance_expense_updates_draft_payrolls_and_carried_balances(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $december = $service->generate(2026, 12);
        $january = $service->generate(2027, 1);

        $expense = Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 6000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        $decemberItem = $december->items()->where('staff_id', $staff->id)->sole();
        $januaryItem = $january->items()->where('staff_id', $staff->id)->sole();

        $this->assertSame('5000.00', $decemberItem->advances);
        $this->assertSame('1000.00', $decemberItem->advance_carry_out);
        $this->assertSame('1000.00', $januaryItem->advances);
        $this->assertSame('4000.00', $januaryItem->net_salary);

        $expense->update(['amount' => 7000]);

        $this->assertSame('5000.00', $decemberItem->refresh()->advances);
        $this->assertSame('2000.00', $decemberItem->advance_carry_out);
        $this->assertSame('2000.00', $januaryItem->refresh()->advances);
        $this->assertSame('3000.00', $januaryItem->net_salary);

        $expense->delete();

        $this->assertFalse($decemberItem->refresh()->advances_auto);
        $this->assertSame('0.00', $decemberItem->advances);
        $this->assertSame('5000.00', $decemberItem->net_salary);
        $this->assertFalse($januaryItem->refresh()->advances_auto);
        $this->assertSame('0.00', $januaryItem->advances);
        $this->assertSame('5000.00', $januaryItem->net_salary);
    }

    public function test_manual_advances_are_preserved_when_no_advance_expense_exists(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);
        $item = $payroll->items()->where('staff_id', $staff->id)->sole();
        $item->update(['advances' => 250, 'net_salary' => 4750]);

        (new PayrollService)->syncAutomaticAdvancesForDraft($payroll);
        $item->refresh();

        $this->assertFalse($item->advances_auto);
        $this->assertSame('250.00', $item->advances);
        $this->assertSame('4750.00', $item->net_salary);
    }

    public function test_approved_payroll_advances_are_locked_against_expense_changes(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        $expense = Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $service->approve($payroll);

        $this->assertSame(PayrollStatus::Approved, $payroll->refresh()->status);
        $this->assertDatabaseHas('payroll_items', [
            'payroll_id' => $payroll->id,
            'staff_id' => $staff->id,
            'advances' => 1000,
            'net_salary' => 4000,
        ]);

        try {
            Expense::create([
                'category' => ExpenseCategory::Advances,
                'amount' => 200,
                'expense_date' => '2026-12-10',
                'target_year' => 2026,
                'target_month' => 12,
                'staff_id' => $staff->id,
            ]);

            $this->fail('Expected validation exception for advance on approved payroll month.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('target_month', $exception->errors());
        }

        try {
            $expense->update(['amount' => 1500]);
            $this->fail('Expected validation exception when updating advance on approved payroll month.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('target_month', $exception->errors());
        }

        try {
            $expense->delete();
            $this->fail('Expected validation exception when deleting advance on approved payroll month.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('target_month', $exception->errors());
        }

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'amount' => 1000,
        ]);
    }

    public function test_late_staff_added_to_current_draft_payroll_have_automatic_advances_applied(): void
    {
        $this->travelTo(Carbon::create(2027, 1, 15, 10));

        $service = new PayrollService;
        Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        $payroll = $service->generate(2027, 1);

        $lateStaff = Staff::create(['name' => 'سارة', 'base_salary' => 0, 'is_active' => true]);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1200,
            'expense_date' => '2027-01-05',
            'target_year' => 2027,
            'target_month' => 1,
            'staff_id' => $lateStaff->id,
        ]);

        $lateStaff->update(['base_salary' => 4000]);

        $item = $payroll->items()->where('staff_id', $lateStaff->id)->sole();

        $this->assertTrue($item->advances_auto);
        $this->assertSame('1200.00', $item->advances);
        $this->assertSame('2800.00', $item->net_salary);
    }
}
