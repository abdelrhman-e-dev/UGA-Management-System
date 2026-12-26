<?php

namespace Tests\Feature\Filament;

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
}
