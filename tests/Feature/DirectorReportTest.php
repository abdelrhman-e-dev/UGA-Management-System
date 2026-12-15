<?php

namespace Tests\Feature;

use App\Enums\DirectorWidget;
use App\Enums\ExpenseCategory;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DirectorReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_visible_widgets_render_on_the_director_report(): void
    {
        $this->authenticate();

        $this->get('/director-report?year=2026&month=7&compare_year=2026&compare_month=6')
            ->assertOk()
            ->assertSee('ملخص يوليو 2026')
            ->assertSee('مقارنة الشهرين')
            ->assertSee('حركة الإيرادات والمصروفات (2026)')
            ->assertSee('مصادر الإيرادات')
            ->assertSee('هيكل المصروفات ونسبة الرواتب')
            ->assertSee('المتأخرات ونسبة التحصيل')
            ->assertSee('اشتراكات اللاعبين النشطين فقط')
            ->assertSee('اللاعبون النشطون فقط')
            ->assertSee('ملخص الرواتب')
            ->assertSee('الجدول السنوي 2026')
            ->assertSee('images/LOGO.png', false)
            ->assertSee('UGA')
            ->assertSee('<title>لوحة المدير | UGA Management System</title>', false)
            ->assertSee('name="description"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('images/logo.svg', false)
            ->assertSee('data-theme-option="system"', false);
    }

    public function test_hidden_widgets_are_not_rendered(): void
    {
        $this->authenticate();

        DirectorSetting::current()->update([
            'visible_widgets' => [DirectorWidget::CurrentMonth->value],
        ]);

        $this->get('/director-report?year=2026&month=7&compare_year=2026&compare_month=6')
            ->assertOk()
            ->assertSee('ملخص يوليو 2026')
            ->assertDontSee('مقارنة الشهرين')
            ->assertDontSee('حركة الإيرادات والمصروفات')
            ->assertDontSee('مصادر الإيرادات')
            ->assertDontSee('هيكل المصروفات ونسبة الرواتب')
            ->assertDontSee('المتأخرات ونسبة التحصيل')
            ->assertDontSee('ملخص الرواتب')
            ->assertDontSee('الجدول السنوي');
    }

    public function test_filters_restrict_current_month_data(): void
    {
        $this->authenticate();
        $this->seedFinancials();

        DirectorSetting::current()->update([
            'visible_widgets' => [DirectorWidget::CurrentMonth->value],
        ]);

        $this->get('/director-report?year=2026&month=7&compare_year=2026&compare_month=6')
            ->assertOk()
            ->assertSee('850.00')
            ->assertDontSee('950.00');
    }

    public function test_comparison_uses_the_selected_compare_month(): void
    {
        $this->authenticate();
        $this->seedFinancials();

        DirectorSetting::current()->update([
            'visible_widgets' => [DirectorWidget::MonthComparison->value],
        ]);

        $this->get('/director-report?year=2026&month=7&compare_year=2026&compare_month=6')
            ->assertOk()
            ->assertSee('مقارنة الشهرين')
            ->assertSee('850.00')
            ->assertSee('450.00');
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

        $july = Subscription::create([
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
            'subscription_id' => $july->id,
            'amount' => 600,
            'paid_at' => '2026-07-10',
        ]);

        $june = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 6,
            'required_amount' => 500,
            'paid_amount' => 400,
            'discount_amount' => 0,
            'arrears_amount' => 100,
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $june->id,
            'amount' => 400,
            'paid_at' => '2026-06-10',
        ]);

        $august = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 8,
            'required_amount' => 1000,
            'paid_amount' => 800,
            'discount_amount' => 0,
            'arrears_amount' => 200,
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $august->id,
            'amount' => 800,
            'paid_at' => '2026-08-10',
        ]);

        Revenue::create([
            'type' => RevenueType::Cafeteria,
            'amount' => 250,
            'revenue_date' => '2026-07-15',
        ]);

        Revenue::create([
            'type' => RevenueType::Other,
            'amount' => 150,
            'revenue_date' => '2026-08-20',
        ]);

        Revenue::create([
            'type' => RevenueType::Other,
            'amount' => 50,
            'revenue_date' => '2026-06-20',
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

        Expense::create([
            'category' => ExpenseCategory::Other,
            'amount' => 200,
            'expense_date' => '2026-08-15',
        ]);

        Expense::create([
            'category' => ExpenseCategory::AcademyOps,
            'amount' => 100,
            'expense_date' => '2026-06-15',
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
