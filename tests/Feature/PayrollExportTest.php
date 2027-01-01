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
        $this->get("/admin/payrolls/{$payroll->id}/print")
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

    public function test_payroll_print_page_renders_default_fields_and_prominent_summary(): void
    {
        Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        Staff::create(['name' => 'سارة', 'base_salary' => 3000, 'is_active' => true]);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => Staff::query()->where('name', 'أحمد')->value('id'),
        ]);

        $payroll = (new PayrollService)->generate(2026, 12);
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.payrolls.print', ['payroll' => $payroll]));

        $response->assertOk()
            ->assertSee('كشف مرتبات ديسمبر 2026')
            ->assertSee('عدد الموظفين')
            ->assertSee('إجمالي المستحقات')
            ->assertSee('السلف المخصومة')
            ->assertSee('صافي الرواتب')
            ->assertSee('8,000.00')
            ->assertSee('1,000.00')
            ->assertSee('7,000.00')
            ->assertSee('id="print-controls"', false)
            ->assertSee('action="/admin/payrolls/'.$payroll->id.'/print"', false)
            ->assertSee('window.print()', false)
            ->assertSee('@media print', false)
            ->assertSee('grid-template-columns: repeat(4, minmax(0, 1fr)) !important;', false)
            ->assertSee('font-size: 15pt', false)
            ->assertSee('const autoPrint = false;', false);

        $html = $response->getContent();
        $printTable = $this->printTableHtml($html);

        foreach ([
            'الموظف',
            'الراتب الأساسي',
            'المكافآت',
            'إضافات أخرى',
            'إجمالي المستحقات',
            'السلف المخصومة',
            'إجمالي الخصومات',
            'صافي الراتب',
        ] as $header) {
            $this->assertStringContainsString('<th>'.$header.'</th>', $printTable);
        }

        $this->assertStringNotContainsString('<th>مرحّل من السابق</th>', $printTable);
        $this->assertStringNotContainsString('<th>مرحّل للشهر التالي</th>', $printTable);
        $this->assertStringNotContainsString('<th>الكافتيريا</th>', $printTable);
        $this->assertStringNotContainsString('<th>أيام الغياب</th>', $printTable);
        $this->assertStringNotContainsString('<th>خصم الغياب</th>', $printTable);
        $this->assertStringNotContainsString('<th>خصومات أخرى</th>', $printTable);
        $this->assertStringNotContainsString('<th>ملاحظات</th>', $printTable);
        $this->assertStringContainsString('أحمد', $printTable);
        $this->assertStringContainsString('سارة', $printTable);
        $this->assertStringContainsString('<th>الإجمالي</th>', $printTable);

        $printResponse = $this->get(route('admin.payrolls.print', [
            'payroll' => $payroll,
            'print' => 1,
        ]));

        $printResponse->assertOk()
            ->assertSee('const autoPrint = true;', false);
    }

    public function test_payroll_print_page_includes_only_selected_fields_and_ignores_unknown_fields(): void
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

        $response = $this->get(route('admin.payrolls.print', [
            'payroll' => $payroll,
            'fields_submitted' => 1,
            'fields' => ['base_salary', 'net_salary', 'unknown_field'],
        ]));

        $response->assertOk()
            ->assertSee('إجمالي المستحقات')
            ->assertSee('عدد الموظفين');

        $printTable = $this->printTableHtml($response->getContent());

        $this->assertStringContainsString('<th>الموظف</th>', $printTable);
        $this->assertStringContainsString('<th>الراتب الأساسي</th>', $printTable);
        $this->assertStringContainsString('<th>صافي الراتب</th>', $printTable);
        $this->assertStringContainsString('5,000.00', $printTable);
        $this->assertStringContainsString('4,000.00', $printTable);
        $this->assertStringNotContainsString('<th>المكافآت</th>', $printTable);
        $this->assertStringNotContainsString('<th>إجمالي المستحقات</th>', $printTable);
        $this->assertStringNotContainsString('<th>إجمالي الخصومات</th>', $printTable);
        $this->assertStringNotContainsString('unknown_field', $printTable);
    }

    public function test_payroll_print_page_can_include_absence_days_with_integer_totals(): void
    {
        $ahmed = Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        $sara = Staff::create(['name' => 'سارة', 'base_salary' => 3000, 'is_active' => true]);

        $payroll = (new PayrollService)->generate(2026, 12);
        $payroll->items()->where('staff_id', $ahmed->id)->update(['absence_days' => 2]);
        $payroll->items()->where('staff_id', $sara->id)->update(['absence_days' => 3]);

        $this->actingAs($this->admin());

        $response = $this->get(route('admin.payrolls.print', [
            'payroll' => $payroll,
            'fields_submitted' => 1,
            'fields' => ['base_salary', 'absence_days', 'net_salary'],
        ]));

        $response->assertOk();

        $printTable = $this->printTableHtml($response->getContent());

        $this->assertStringContainsString('<th>الموظف</th>', $printTable);
        $this->assertStringContainsString('<th>الراتب الأساسي</th>', $printTable);
        $this->assertStringContainsString('<th>أيام الغياب</th>', $printTable);
        $this->assertStringContainsString('<th>صافي الراتب</th>', $printTable);
        $this->assertStringContainsString('<td class="is-number">2</td>', $printTable);
        $this->assertStringContainsString('<td class="is-number">3</td>', $printTable);
        $this->assertStringContainsString('<th class="is-number">5</th>', $printTable);
        $this->assertStringNotContainsString('<th>المكافآت</th>', $printTable);
    }

    public function test_payroll_print_page_always_keeps_the_employee_column(): void
    {
        Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        $payroll = (new PayrollService)->generate(2026, 12);
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.payrolls.print', [
            'payroll' => $payroll,
            'fields_submitted' => 1,
        ]));

        $response->assertOk();

        $printTable = $this->printTableHtml($response->getContent());

        $this->assertStringContainsString('<th>الموظف</th>', $printTable);
        $this->assertStringContainsString('<th>الإجمالي</th>', $printTable);
        $this->assertStringNotContainsString('<th>الراتب الأساسي</th>', $printTable);
        $this->assertStringNotContainsString('<th>صافي الراتب</th>', $printTable);
    }

    public function test_print_route_keeps_the_admin_session_authenticated(): void
    {
        Staff::create(['name' => 'أحمد', 'base_salary' => 5000, 'is_active' => true]);
        $payroll = (new PayrollService)->generate(2026, 12);
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->get(route('admin.payrolls.print', ['payroll' => $payroll]))->assertOk();

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/payrolls')->assertOk();
    }

    public function test_payroll_print_page_handles_an_empty_payroll(): void
    {
        $payroll = (new PayrollService)->generate(2026, 12);
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.payrolls.print', ['payroll' => $payroll]));

        $response->assertOk()
            ->assertSee('لا توجد بنود مرتبات في هذا الكشف.');

        $printTable = $this->printTableHtml($response->getContent());

        $this->assertStringContainsString('<th>الموظف</th>', $printTable);
        $this->assertStringNotContainsString('<th>الإجمالي</th>', $printTable);
        $this->assertStringContainsString('لا توجد بنود مرتبات في هذا الكشف.', $printTable);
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

    private function printTableHtml(string $html): string
    {
        $mainPosition = strpos($html, '<main class="print-sheet">');
        $this->assertNotFalse($mainPosition);

        $tablePosition = strpos($html, '<table>', $mainPosition);
        $this->assertNotFalse($tablePosition);

        $endPosition = strpos($html, '</table>', $tablePosition);
        $this->assertNotFalse($endPosition);

        return substr($html, $tablePosition, $endPosition - $tablePosition + strlen('</table>'));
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
