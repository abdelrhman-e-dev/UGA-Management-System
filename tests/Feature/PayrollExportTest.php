<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\UserRole;
use App\Filament\Pages\StaffPayrollStatement;
use App\Filament\Resources\StaffResource\Pages\ListStaff;
use App\Models\Expense;
use App\Models\Staff;
use App\Models\User;
use App\Services\DirectorReportService;
use App\Services\PayrollExportService;
use App\Services\PayrollService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PayrollExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_payroll_and_statement_exports_require_authentication(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        $payroll = (new PayrollService)->generate(2026, 12);

        $this->get("/admin/payrolls/{$payroll->id}/export/pdf")
            ->assertRedirect(route('filament.admin.auth.login'));
        $this->get("/admin/payrolls/{$payroll->id}/export/excel")
            ->assertRedirect(route('filament.admin.auth.login'));
        $this->get("/admin/staff/{$staff->id}/statement/export/pdf")
            ->assertRedirect(route('filament.admin.auth.login'));
        $this->get("/admin/staff/{$staff->id}/statement/export/excel")
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_payroll_excel_and_pdf_include_gross_advances_and_net(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        $payroll = (new PayrollService)->generate(2026, 12);
        $this->actingAs($this->admin());

        $excelResponse = $this->get("/admin/payrolls/{$payroll->id}/export/excel");
        $excelResponse->assertOk();
        $excelResponse->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

        $spreadsheet = $this->loadSpreadsheet($excelResponse->getContent());
        $sheet = $spreadsheet->getSheetByName('مرتبات ديسمبر 2026');

        $this->assertNotNull($sheet);
        $this->assertSame('كشف مرتبات ديسمبر 2026', $sheet->getCell('A1')->getValue());
        $this->assertSame('أحمد', $sheet->getCell('A4')->getValue());
        $this->assertEquals(5000, $sheet->getCell('B4')->getValue());
        $this->assertEquals(5000, $sheet->getCell('E4')->getValue());
        $this->assertEquals(1000, $sheet->getCell('F4')->getValue());
        $this->assertEquals(4000, $sheet->getCell('M4')->getValue());
        $this->assertSame('الإجمالي', $sheet->getCell('A5')->getValue());
        $spreadsheet->disconnectWorksheets();

        $pdfResponse = $this->get("/admin/payrolls/{$payroll->id}/export/pdf");
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $html = app(PayrollExportService::class)->payrollPdfHtml($payroll);

        $this->assertStringContainsString('كشف مرتبات ديسمبر 2026', $html);
        $this->assertStringContainsString('إجمالي المستحقات', $html);
        $this->assertStringContainsString('السلف المخصومة', $html);
        $this->assertStringContainsString('صافي الراتب', $html);
        $this->assertStringContainsString('5,000.00', $html);
        $this->assertStringContainsString('1,000.00', $html);
        $this->assertStringContainsString('4,000.00', $html);
    }

    public function test_employee_statement_includes_approved_and_draft_payrolls_in_excel_and_pdf(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        $service = new PayrollService;

        $november = $service->generate(2026, 11);
        $service->approve($november);
        $december = $service->generate(2026, 12);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        $this->actingAs($this->admin());

        $excelResponse = $this->get(
            "/admin/staff/{$staff->id}/statement/export/excel?from_year=2026&from_month=11&to_year=2026&to_month=12",
        );
        $excelResponse->assertOk();

        $spreadsheet = $this->loadSpreadsheet($excelResponse->getContent());
        $sheet = $spreadsheet->getSheetByName('كشف مرتبات الموظف');

        $this->assertNotNull($sheet);
        $this->assertSame('كشف مرتبات الموظف: أحمد', $sheet->getCell('A1')->getValue());
        $this->assertSame('نوفمبر 2026', $sheet->getCell('A4')->getValue());
        $this->assertSame('معتمد', $sheet->getCell('B4')->getValue());
        $this->assertEquals(5000, $sheet->getCell('F4')->getValue());
        $this->assertEquals(5000, $sheet->getCell('N4')->getValue());
        $this->assertSame('ديسمبر 2026', $sheet->getCell('A5')->getValue());
        $this->assertSame('مسودة', $sheet->getCell('B5')->getValue());
        $this->assertEquals(5000, $sheet->getCell('F5')->getValue());
        $this->assertEquals(1000, $sheet->getCell('G5')->getValue());
        $this->assertEquals(4000, $sheet->getCell('N5')->getValue());
        $this->assertSame('الإجمالي', $sheet->getCell('A6')->getValue());
        $spreadsheet->disconnectWorksheets();

        $pdfResponse = $this->get(
            "/admin/staff/{$staff->id}/statement/export/pdf?from_year=2026&from_month=11&to_year=2026&to_month=12",
        );
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $html = app(PayrollExportService::class)->staffStatementPdfHtml($staff, 2026, 11, 2026, 12);

        $this->assertStringContainsString('كشف مرتبات الموظف: أحمد', $html);
        $this->assertStringContainsString('نوفمبر 2026', $html);
        $this->assertStringContainsString('معتمد', $html);
        $this->assertStringContainsString('ديسمبر 2026', $html);
        $this->assertStringContainsString('مسودة', $html);
        $this->assertStringContainsString('4,000.00', $html);
    }

    public function test_staff_payroll_statement_page_and_staff_table_action_work(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        (new PayrollService)->generate(2026, 11);

        $this->actingAs($this->admin());

        $this->get('/admin/staff-payroll-statement?staff_id='.$staff->id)
            ->assertOk()
            ->assertSee('كشف مرتبات موظف')
            ->assertSee('أحمد')
            ->assertSee('تصدير Excel')
            ->assertSee('تصدير PDF');

        Livewire::test(ListStaff::class)
            ->assertTableActionVisible('payroll_statement', $staff);

        $url = StaffPayrollStatement::getUrl(['staff_id' => $staff->id]);
        $this->assertStringContainsString('staff_id='.$staff->id, $url);
    }

    public function test_director_payroll_summary_includes_gross_and_advances(): void
    {
        $staff = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        (new PayrollService)->generate(2026, 12);

        $report = app(DirectorReportService::class)->build(2026, 12, 2026, 11);

        $this->assertSame(5000.0, $report['payroll']['gross_total']);
        $this->assertSame(1000.0, $report['payroll']['advances_total']);
        $this->assertSame(4000.0, $report['payroll']['net_total']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    private function loadSpreadsheet(string $contents)
    {
        $path = tempnam(sys_get_temp_dir(), 'uga-payroll-export-').'.xlsx';

        file_put_contents($path, $contents);

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }
}
