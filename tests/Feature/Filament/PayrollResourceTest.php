<?php

namespace Tests\Feature\Filament;

use App\Enums\ExpenseCategory;
use App\Enums\PayrollStatus;
use App\Enums\UserRole;
use App\Filament\Resources\PayrollResource\Pages\EditPayroll;
use App\Filament\Resources\PayrollResource\Pages\ListPayrolls;
use App\Filament\Resources\PayrollResource\RelationManagers\ItemsRelationManager;
use App\Models\Expense;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\User;
use App\Services\PayrollService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PayrollResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_payroll_pages_render(): void
    {
        Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);

        $this->get('/admin/payrolls')
            ->assertOk()
            ->assertSee('ديسمبر')
            ->assertSee('مسودة');

        $this->get("/admin/payrolls/{$payroll->id}/edit")
            ->assertOk()
            ->assertSee('بنود المرتبات')
            ->assertSee('أحمد المدرب')
            ->assertSee('صافي الراتب');
    }

    public function test_generate_action_creates_the_month_sheet(): void
    {
        Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);
        Staff::create(['name' => 'غير نشط', 'base_salary' => 2000, 'is_active' => false]);

        Livewire::test(ListPayrolls::class)
            ->callAction('generate', data: [
                'year' => 2026,
                'month' => 12,
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('payrolls', [
            'year' => 2026,
            'month' => 12,
            'status' => PayrollStatus::Draft->value,
        ]);
        $this->assertDatabaseCount('payroll_items', 1);
    }

    public function test_approve_action_locks_and_posts(): void
    {
        $staff = Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);

        $payroll->items->firstWhere('staff_id', $staff->id)->update([
            'cafeteria_deduction' => 200,
            'net_salary' => 4800,
        ]);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->callAction('approve');

        $this->assertDatabaseHas('payrolls', [
            'id' => $payroll->id,
            'status' => PayrollStatus::Approved->value,
        ]);
        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);
    }

    public function test_an_approved_payroll_and_its_items_remain_editable(): void
    {
        $staff = Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $item = $payroll->items()->firstWhere('staff_id', $staff->id);

        $item->update([
            'cafeteria_deduction' => 100,
            'net_salary' => 4900,
        ]);

        $payroll = $service->approve($payroll);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->assertSee('حفظ التغييرات');

        Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $payroll,
            'pageClass' => EditPayroll::class,
        ])
            ->assertTableActionVisible('create')
            ->assertTableActionVisible('edit', $item)
            ->assertTableActionVisible('delete', $item)
            ->callTableAction('edit', $item, data: [
                'staff_id' => $staff->id,
                'base_salary' => 5000,
                'month_days' => 31,
                'attended_days' => 31,
                'absence_days' => 0,
                'bonus' => 0,
                'other_additions' => 0,
                'advances' => 0,
                'cafeteria_deduction' => 200,
                'absence_deduction' => 0,
                'other_deductions' => 0,
                'carried_from_previous' => 0,
                'carried_to_next' => 0,
                'net_salary' => 4800,
                'notes' => null,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('payroll_items', [
            'id' => $item->id,
            'cafeteria_deduction' => 200,
            'net_salary' => 4800,
        ]);
        $this->assertSame(PayrollStatus::Approved, $payroll->refresh()->status);
        $this->assertSame('4800.00', Expense::sole()->amount);
        $this->assertSame('200.00', Revenue::sole()->amount);
    }

    public function test_editing_a_draft_item_recalculates_automatic_advances_and_carries_the_remainder(): void
    {
        $staff = Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);
        $item = $payroll->items()->where('staff_id', $staff->id)->sole();

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 3000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $payroll,
            'pageClass' => EditPayroll::class,
        ])
            ->callTableAction('edit', $item, data: [
                'staff_id' => $staff->id,
                'base_salary' => 5000,
                'month_days' => 31,
                'attended_days' => 31,
                'absence_days' => 0,
                'bonus' => 0,
                'other_additions' => 0,
                'cafeteria_deduction' => 0,
                'absence_deduction' => 0,
                'other_deductions' => 4000,
                'carried_from_previous' => 0,
                'carried_to_next' => 0,
                'net_salary' => 0,
                'notes' => null,
            ])
            ->assertHasNoTableActionErrors();

        $item->refresh();

        $this->assertTrue($item->advances_auto);
        $this->assertSame('0.00', $item->advance_carry_in);
        $this->assertSame('1000.00', $item->advances);
        $this->assertSame('2000.00', $item->advance_carry_out);
        $this->assertSame('0.00', $item->net_salary);
    }

    public function test_current_month_export_actions_are_enabled_only_when_the_payroll_exists(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        Livewire::test(ListPayrolls::class)
            ->assertActionVisible('export_current_excel')
            ->assertActionVisible('export_current_pdf')
            ->assertActionVisible('print_current')
            ->assertActionDisabled('export_current_excel')
            ->assertActionDisabled('export_current_pdf')
            ->assertActionDisabled('print_current');

        $payroll = (new PayrollService)->generate(2026, 12);

        Livewire::test(ListPayrolls::class)
            ->assertActionEnabled('export_current_excel')
            ->assertActionEnabled('export_current_pdf')
            ->assertActionEnabled('print_current')
            ->assertActionHasUrl('export_current_excel', route('admin.payrolls.export.excel', $payroll))
            ->assertActionHasUrl('export_current_pdf', route('admin.payrolls.export.pdf', $payroll))
            ->assertActionHasUrl('print_current', route('admin.payrolls.print', ['payroll' => $payroll], false));
    }

    public function test_print_actions_open_the_print_page_for_payroll_records(): void
    {
        Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);
        $payroll = (new PayrollService)->generate(2026, 12);
        $printUrl = route('admin.payrolls.print', ['payroll' => $payroll], false);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->assertActionVisible('print')
            ->assertActionHasUrl('print', $printUrl);

        Livewire::test(ListPayrolls::class)
            ->assertTableActionVisible('print', $payroll)
            ->assertTableActionHasUrl('print', $printUrl, $payroll);
    }

    public function test_sync_postings_action_is_only_available_for_approved_payrolls(): void
    {
        Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->assertActionHidden('sync_postings');

        (new PayrollService)->approve($payroll);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->assertActionVisible('sync_postings');
    }

    public function test_sync_postings_action_recreates_missing_postings(): void
    {
        $staff = Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $payroll->items()->firstWhere('staff_id', $staff->id)->update([
            'cafeteria_deduction' => 200,
            'net_salary' => 4800,
        ]);
        $payroll = $service->approve($payroll);

        Expense::query()->delete();
        Revenue::query()->delete();

        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseCount('revenues', 0);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->callAction('sync_postings')
            ->assertHasNoActionErrors();

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);
        $this->assertSame('4800.00', Expense::sole()->amount);
        $this->assertSame($payroll->id, Expense::sole()->payroll_id);
        $this->assertSame('200.00', Revenue::sole()->amount);
        $this->assertSame($payroll->id, Revenue::sole()->payroll_id);
    }

    public function test_sync_staff_action_adds_missing_staff_to_an_approved_payroll_and_updates_postings(): void
    {
        Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->approve($service->generate(2026, 12));

        $lateStaff = Staff::create(['name' => 'سارة المدربة', 'base_salary' => 3000, 'is_active' => true]);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->callAction('sync_staff')
            ->assertHasNoActionErrors();

        $this->assertDatabaseCount('payroll_items', 2);
        $this->assertDatabaseHas('payroll_items', [
            'payroll_id' => $payroll->id,
            'staff_id' => $lateStaff->id,
            'net_salary' => 3000,
        ]);
        $this->assertSame('8000.00', Expense::sole()->amount);
    }

    public function test_sync_postings_action_does_not_duplicate_existing_postings(): void
    {
        $staff = Staff::create(['name' => 'أحمد المدرب', 'base_salary' => 5000, 'is_active' => true]);

        $service = new PayrollService;
        $payroll = $service->generate(2026, 12);
        $payroll->items()->firstWhere('staff_id', $staff->id)->update([
            'cafeteria_deduction' => 200,
            'net_salary' => 4800,
        ]);
        $payroll = $service->approve($payroll);

        Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
            ->callAction('sync_postings')
            ->assertHasNoActionErrors()
            ->callAction('sync_postings')
            ->assertHasNoActionErrors();

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseCount('revenues', 1);
        $this->assertSame('4800.00', Expense::sole()->amount);
        $this->assertSame('200.00', Revenue::sole()->amount);
    }
}
