<?php

namespace Tests\Feature;

use App\Enums\DirectorWidget;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\PayrollStatus;
use App\Enums\PlayerStatus;
use App\Enums\RevenueType;
use App\Models\DirectorSetting;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Player;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Services\DirectorExportService;
use App\Services\DirectorReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DirectorExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports_require_director_login(): void
    {
        $this->get('/director-report/export/pdf')
            ->assertRedirect('/director-report/login');

        $this->get('/director-report/export/excel')
            ->assertRedirect('/director-report/login');
    }

    public function test_pdf_export_returns_pdf_and_omits_hidden_widgets(): void
    {
        $this->authenticate();
        $this->seedFinancials();

        DirectorSetting::current()->update([
            'visible_widgets' => [DirectorWidget::CurrentMonth->value],
        ]);

        $response = $this->get('/director-report/export/pdf?year=2026&month=7&compare_year=2026&compare_month=6');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = app(DirectorExportService::class)->pdfHtml(
            app(DirectorReportService::class)->build(2026, 7, 2026, 6),
            DirectorSetting::current()->visibleWidgetList(),
        );

        $this->assertStringContainsString('ملخص يوليو 2026', $html);
        $this->assertStringContainsString('اشتراكات كاش', $html);
        $this->assertStringContainsString('اشتراكات إنستاباي', $html);
        $this->assertStringContainsString('850.00', $html);
        $this->assertStringNotContainsString('مقارنة الشهرين', $html);
        $this->assertStringNotContainsString('ملخص الرواتب', $html);
        $this->assertStringNotContainsString('الجدول السنوي', $html);
    }

    public function test_excel_export_only_contains_visible_widget_sheets(): void
    {
        $this->authenticate();
        $this->seedFinancials();

        DirectorSetting::current()->update([
            'visible_widgets' => [
                DirectorWidget::CurrentMonth->value,
                DirectorWidget::PayrollSummary->value,
            ],
        ]);

        $response = $this->get('/director-report/export/excel?year=2026&month=7&compare_year=2026&compare_month=6');

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

        $spreadsheet = $this->loadSpreadsheet($response->getContent());
        $sheetNames = $spreadsheet->getSheetNames();

        $this->assertCount(2, $sheetNames);
        $this->assertContains('ملخص الشهر', $sheetNames);
        $this->assertContains('الرواتب', $sheetNames);
        $this->assertNotContains('مقارنة الشهرين', $sheetNames);
        $this->assertNotContains('الجدول السنوي', $sheetNames);

        $payroll = $spreadsheet->getSheetByName('الرواتب');
        $this->assertSame('الحالة', $payroll->getCell('A4')->getValue());
        $this->assertSame('معتمد', $payroll->getCell('B4')->getValue());

        $spreadsheet->disconnectWorksheets();
    }

    public function test_excel_export_respects_selected_filters(): void
    {
        $this->authenticate();
        $this->seedFinancials();

        DirectorSetting::current()->update([
            'visible_widgets' => [DirectorWidget::CurrentMonth->value],
        ]);

        $response = $this->get('/director-report/export/excel?year=2026&month=7&compare_year=2026&compare_month=6');

        $response->assertOk();

        $spreadsheet = $this->loadSpreadsheet($response->getContent());
        $sheet = $spreadsheet->getSheetByName('ملخص الشهر');

        $this->assertSame('ملخص يوليو 2026', $sheet->getCell('A1')->getValue());
        $this->assertSame('الإيرادات', $sheet->getCell('A4')->getValue());
        $this->assertEquals(850, $sheet->getCell('B4')->getValue());
        $this->assertSame('اشتراكات كاش', $sheet->getCell('A6')->getValue());
        $this->assertEquals(400, $sheet->getCell('B6')->getValue());
        $this->assertSame('اشتراكات إنستاباي', $sheet->getCell('A7')->getValue());
        $this->assertEquals(200, $sheet->getCell('B7')->getValue());
        $this->assertEquals(200, $sheet->getCell('B12')->getValue());
        $this->assertEquals(70, $sheet->getCell('B17')->getValue());

        $spreadsheet->disconnectWorksheets();
    }

    private function loadSpreadsheet(string $contents)
    {
        $path = tempnam(sys_get_temp_dir(), 'uga-export-').'.xlsx';

        file_put_contents($path, $contents);

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    private function authenticate(): void
    {
        DirectorSetting::current()->update([
            'access_password' => Hash::make('director123'),
        ]);

        $this->post('/director-report/login', ['password' => 'director123'])
            ->assertRedirect('/director-report');
    }

    private function seedFinancials(): void
    {
        $team = Team::create(['name' => 'فريق', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة',
            'default_fee' => 1000,
        ]);

        $player = Player::create([
            'full_name' => 'لاعب اختبار',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $staff = Staff::create([
            'name' => 'مدرب',
            'base_salary' => 500,
            'is_active' => true,
        ]);

        $subscription = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 1000,
            'paid_amount' => 600,
            'discount_amount' => 100,
            'arrears_amount' => 300,
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 400,
            'payment_method' => PaymentMethod::Cash,
            'paid_at' => '2026-07-10',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 200,
            'payment_method' => PaymentMethod::InstaPay,
            'paid_at' => '2026-07-20',
        ]);

        Revenue::create([
            'type' => RevenueType::Cafeteria,
            'amount' => 250,
            'revenue_date' => '2026-07-15',
        ]);

        Expense::create([
            'category' => ExpenseCategory::Salaries,
            'amount' => 500,
            'expense_date' => '2026-07-31',
        ]);

        Expense::create([
            'category' => ExpenseCategory::AcademyOps,
            'amount' => 150,
            'expense_date' => '2026-07-05',
        ]);

        $payroll = Payroll::create([
            'year' => 2026,
            'month' => 7,
            'status' => PayrollStatus::Approved,
            'approved_at' => '2026-07-31 10:00:00',
        ]);

        $payroll->items()->create([
            'staff_id' => $staff->id,
            'base_salary' => 500,
            'month_days' => 30,
            'attended_days' => 30,
            'net_salary' => 500,
        ]);
    }
}
