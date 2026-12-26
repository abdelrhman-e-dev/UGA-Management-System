<?php

namespace Tests\Feature\Filament;

use App\Enums\ExpenseCategory;
use App\Enums\PayrollStatus;
use App\Enums\PlayerStatus;
use App\Enums\RevenueType;
use App\Enums\UserRole;
use App\Filament\Widgets\AcademyStatsOverview;
use App\Filament\Widgets\ExpenseStructureChart;
use App\Filament\Widgets\FinanceStatsOverview;
use App\Filament\Widgets\IncomeExpenseChart;
use App\Filament\Widgets\PlayerStatusChart;
use App\Filament\Widgets\TeamGroupsSummary;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Player;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Services\PayrollService;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class AdminStatsWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_admin_stats_widgets_show_current_month_totals(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 1000,
        ]);

        $player = Player::create([
            'full_name' => 'لاعب اختبار',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        Player::create([
            'full_name' => 'اللاعب الموقوف',
            'guardian_phone' => '01100000001',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Suspended,
        ]);

        Player::create([
            'full_name' => 'اللاعب المنتهي',
            'guardian_phone' => '01100000002',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Expired,
        ]);

        $subscription = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => now()->year,
            'month' => now()->month,
            'required_amount' => 1000,
            'paid_amount' => 600,
            'discount_amount' => 100,
            'arrears_amount' => 300,
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 600,
            'paid_at' => now()->toDateString(),
        ]);

        Revenue::create([
            'type' => RevenueType::Cafeteria,
            'amount' => 250,
            'revenue_date' => now()->toDateString(),
        ]);

        $staff = Staff::create([
            'name' => 'أحمد المدرب',
            'base_salary' => 500,
            'is_active' => true,
        ]);

        $payroll = Payroll::create([
            'year' => now()->year,
            'month' => now()->month,
            'status' => PayrollStatus::Draft,
        ]);

        $payroll->items()->create([
            'staff_id' => $staff->id,
            'base_salary' => 500,
            'month_days' => now()->daysInMonth,
            'attended_days' => now()->daysInMonth,
            'net_salary' => 500,
        ]);

        Expense::create([
            'category' => ExpenseCategory::Salaries,
            'amount' => 500,
            'expense_date' => now()->toDateString(),
            'payroll_id' => $payroll->id,
        ]);

        Expense::create([
            'category' => ExpenseCategory::AcademyOps,
            'amount' => 150,
            'expense_date' => now()->toDateString(),
        ]);

        Livewire::test(AcademyStatsOverview::class)
            ->assertSee('اللاعبون النشطون')
            ->assertSee('من إجمالي 1 لاعب')
            ->assertSee('1,000.00 ج.م')
            ->assertSee('600.00 ج.م')
            ->assertSee('300.00 ج.م')
            ->assertSee('الموظفون النشطون');

        Livewire::test(FinanceStatsOverview::class)
            ->assertSee('850.00 ج.م')
            ->assertSee('650.00 ج.م')
            ->assertSee('200.00 ج.م')
            ->assertSee('500.00 ج.م')
            ->assertSee('مسودة');

        Livewire::test(IncomeExpenseChart::class)
            ->assertSee('الإيرادات والمصروفات شهرياً')
            ->assertSee('الإيرادات')
            ->assertSee('المصروفات');

        Livewire::test(ExpenseStructureChart::class)
            ->assertSee('هيكل المصروفات')
            ->assertSee(ExpenseCategory::Salaries->getLabel())
            ->assertSee(ExpenseCategory::AcademyOps->getLabel());

        Livewire::test(PlayerStatusChart::class)
            ->assertSee('توزيع حالات اللاعبين')
            ->assertSee(PlayerStatus::Active->getLabel())
            ->assertSee(PlayerStatus::Suspended->getLabel());

        Livewire::test(TeamGroupsSummary::class)
            ->assertSee('ملخص مجموعات الفرق')
            ->assertSee($team->name)
            ->assertSee($group->name);

        $panel = Filament::getPanel('admin');

        $this->assertSame('Cairo', $panel->getFontFamily());
        $this->assertTrue($panel->hasDarkMode());
        $this->assertSame(ThemeMode::System, $panel->getDefaultThemeMode());

        $brandLogo = (string) $panel->getBrandLogo();

        $this->assertStringContainsString('images/LOGO.png', $brandLogo);
        $this->assertStringContainsString('UGA', $brandLogo);
        $this->assertSame('2.25rem', $panel->getBrandLogoHeight());

        $widgets = $panel->getWidgets();

        $this->assertNotContains(AccountWidget::class, $widgets);
        $this->assertNotContains(FilamentInfoWidget::class, $widgets);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('images/LOGO.png', false)
            ->assertSee('UGA')
            ->assertSee('اللاعبون النشطون')
            ->assertSee('إيرادات الشهر')
            ->assertSee('الإيرادات والمصروفات شهرياً')
            ->assertSee('هيكل المصروفات')
            ->assertSee('توزيع حالات اللاعبين')
            ->assertSee('ملخص مجموعات الفرق');
    }

    public function test_expense_structure_chart_renders_utilities_and_private_categories(): void
    {
        Expense::create([
            'category' => ExpenseCategory::Utilities,
            'amount' => 300,
            'expense_date' => now()->toDateString(),
        ]);

        Expense::create([
            'category' => ExpenseCategory::Private,
            'amount' => 150,
            'expense_date' => now()->toDateString(),
        ]);

        Livewire::test(ExpenseStructureChart::class)
            ->assertSee(ExpenseCategory::Utilities->getLabel())
            ->assertSee(ExpenseCategory::Private->getLabel());
    }

    public function test_widgets_allocate_expenses_to_the_target_month(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12), function (): void {
            Expense::create([
                'category' => ExpenseCategory::Utilities,
                'amount' => 300,
                'expense_date' => '2026-11-30',
                'target_year' => 2026,
                'target_month' => 12,
            ]);

            Expense::create([
                'category' => ExpenseCategory::AcademyOps,
                'amount' => 100,
                'expense_date' => '2026-12-10',
                'target_year' => 2027,
                'target_month' => 1,
            ]);

            Livewire::test(FinanceStatsOverview::class)
                ->assertSee('300.00 ج.م');

            Livewire::test(ExpenseStructureChart::class)
                ->assertSee(ExpenseCategory::Utilities->getLabel())
                ->assertDontSee(ExpenseCategory::AcademyOps->getLabel());
        });
    }

    public function test_finance_stats_allocate_prepaid_income_to_the_current_month(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12), function (): void {
            $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

            $group = TrainingGroup::create([
                'team_id' => $team->id,
                'name' => 'مجموعة أ',
                'default_fee' => 1000,
            ]);

            $player = Player::create([
                'full_name' => 'محمد أحمد',
                'guardian_phone' => '01100000000',
                'training_group_id' => $group->id,
                'status' => PlayerStatus::Active,
            ]);

            $subscription = Subscription::create([
                'player_id' => $player->id,
                'training_group_id' => $group->id,
                'year' => 2026,
                'month' => 12,
                'required_amount' => 1000,
                'paid_amount' => 900,
                'discount_amount' => 0,
                'arrears_amount' => 100,
            ]);

            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'amount' => 600,
                'paid_at' => '2026-11-20',
            ]);

            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'amount' => 300,
                'paid_at' => '2027-01-15',
            ]);

            Livewire::test(FinanceStatsOverview::class)
                ->assertSee('900.00 ج.م');
        });
    }

    public function test_finance_stats_show_gross_advances_and_net_payroll_separately(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $staff = Staff::create([
            'name' => 'أحمد المدرب',
            'base_salary' => 5000,
            'is_active' => true,
        ]);

        Expense::create([
            'category' => ExpenseCategory::Advances,
            'amount' => 1000,
            'expense_date' => '2026-12-05',
            'target_year' => 2026,
            'target_month' => 12,
            'staff_id' => $staff->id,
        ]);

        app(PayrollService::class)->generate(2026, 12);

        Livewire::test(FinanceStatsOverview::class)
            ->assertSee('إجمالي رواتب ديسمبر')
            ->assertSee('السلف المخصومة من الرواتب')
            ->assertSee('صافي رواتب ديسمبر')
            ->assertSee('5,000.00 ج.م')
            ->assertSee('1,000.00 ج.م')
            ->assertSee('4,000.00 ج.م');
    }

    public function test_admin_panel_uses_the_svg_logo_as_its_favicon(): void
    {
        $this->assertStringContainsString('images/logo.svg', Filament::getPanel('admin')->getFavicon());
    }
}
