<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\PayrollStatus;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\TrainingGroup;
use Illuminate\Support\Facades\File;
use Tests\Support\LegacyImportTestCase;

class ImportLegacyDataTest extends LegacyImportTestCase
{
    public function test_dry_run_does_not_persist_anything(): void
    {
        $this->writeFixtures();

        $this->artisan('import:legacy', ['--directory' => $this->directory])
            ->assertExitCode(0);

        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('job_grades', 1);
        $this->assertDatabaseHas('job_grades', ['title' => 'مدير كافيتريا']);
        $this->assertDatabaseCount('staff', 0);
        $this->assertDatabaseCount('training_groups', 0);
        $this->assertDatabaseCount('payrolls', 0);
        $this->assertDatabaseCount('payroll_items', 0);
        $this->assertDatabaseCount('revenues', 0);
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_commit_imports_master_and_financial_data(): void
    {
        $this->writeFixtures();

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('teams', 2);
        $this->assertDatabaseCount('job_grades', 2);
        $this->assertDatabaseHas('job_grades', [
            'title' => 'مدرب',
            'coach_role' => 'trainer',
        ]);
        $this->assertDatabaseCount('staff', 2);
        $this->assertDatabaseCount('training_groups', 1);
        $this->assertDatabaseCount('payrolls', 1);
        $this->assertDatabaseCount('payroll_items', 1);
        $this->assertDatabaseCount('revenues', 2);
        $this->assertDatabaseCount('expenses', 7);

        $this->assertDatabaseMissing('teams', ['name' => 'فني تحت 6']);

        $employee = Staff::query()->where('name', 'أحمد')->sole();
        $owner = Staff::query()->where('name', 'د. محمود')->sole();

        $this->assertTrue($employee->is_active);
        $this->assertFalse($owner->is_active);

        $group = TrainingGroup::query()->sole();
        $this->assertSame('فني بنات تحت 6', $group->name);
        $this->assertSame('750.00', $group->default_fee);
        $this->assertSame('فني بنات', $group->team->name);

        $payroll = Payroll::query()->sole();
        $this->assertSame(PayrollStatus::Draft, $payroll->status);

        $item = PayrollItem::query()->sole();
        $this->assertSame('1000.00', $item->base_salary);
        $this->assertSame('100.00', $item->bonus);
        $this->assertSame('50.00', $item->other_additions);
        $this->assertSame('20.00', $item->advances);
        $this->assertSame('30.00', $item->cafeteria_deduction);
        $this->assertSame('40.00', $item->absence_deduction);
        $this->assertSame('10.00', $item->other_deductions);
        $this->assertSame('1050.00', $item->net_salary);
        $this->assertSame(30, $item->month_days);
        $this->assertSame(29, $item->attended_days);
        $this->assertSame(1, $item->absence_days);

        $this->assertSame('150.00', Revenue::query()->where('type', 'private')->sole()->amount);
        $this->assertSame('100.00', Revenue::query()->where('type', 'cafeteria')->sole()->amount);
        $this->assertSame(138.0, (float) Expense::query()->sum('amount'));

        $privateExpense = Expense::query()
            ->where('description', 'Legacy inventory import: private captains')
            ->sole();

        $this->assertSame(ExpenseCategory::Private, $privateExpense->category);
        $this->assertSame(2026, $privateExpense->target_year);
        $this->assertSame(7, $privateExpense->target_month);
        $this->assertSame(
            ExpenseCategory::Utilities,
            Expense::query()->where('description', 'Legacy inventory import: electricity')->sole()->category,
        );
        $this->assertSame(
            ExpenseCategory::Utilities,
            Expense::query()->where('description', 'Legacy inventory import: rent and water')->sole()->category,
        );

        $this->assertDatabaseMissing('expenses', [
            'description' => 'Legacy inventory import: owner drawings',
        ]);
    }

    public function test_opening_balance_expenses_are_imported_without_subscription_cash(): void
    {
        $this->writeFixtures(openingBalanceRentWater: 25);

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(0);

        $expense = Expense::query()
            ->where('description', 'Legacy inventory import: opening balance rent and water')
            ->sole();

        $this->assertSame('25.00', $expense->amount);
        $this->assertSame(ExpenseCategory::Utilities, $expense->category);
        $this->assertSame('2026-07-01', $expense->expense_date->toDateString());
        $this->assertSame(2026, $expense->target_year);
        $this->assertSame(7, $expense->target_month);
        $this->assertSame(163.0, (float) Expense::query()->sum('amount'));
    }

    public function test_repeated_commit_is_idempotent(): void
    {
        $this->writeFixtures();

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(0);

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('teams', 2);
        $this->assertDatabaseCount('job_grades', 2);
        $this->assertDatabaseCount('staff', 2);
        $this->assertDatabaseCount('training_groups', 1);
        $this->assertDatabaseCount('payrolls', 1);
        $this->assertDatabaseCount('payroll_items', 1);
        $this->assertDatabaseCount('revenues', 2);
        $this->assertDatabaseCount('expenses', 7);
    }

    public function test_missing_required_file_fails_without_writing(): void
    {
        $this->writeFixtures();
        File::delete($this->directory.'/payroll_items_2026.csv');

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(1);

        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('staff', 0);
        $this->assertDatabaseCount('payrolls', 0);
        $this->assertDatabaseCount('revenues', 0);
    }

    public function test_unknown_staff_key_rolls_back_the_commit(): void
    {
        $this->writeFixtures(payrollStaffKey: 'staff_999');

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(1);

        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('staff', 0);
        $this->assertDatabaseCount('payrolls', 0);
        $this->assertDatabaseCount('revenues', 0);
    }
}
