<?php

namespace Tests\Feature\Filament;

use App\Enums\PayrollStatus;
use App\Enums\UserRole;
use App\Filament\Resources\PayrollResource\Pages\EditPayroll;
use App\Filament\Resources\PayrollResource\Pages\ListPayrolls;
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
}
