<?php

namespace Tests\Feature\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\PayrollStatus;
use App\Enums\PlayerStatus;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Player;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Services\DirectorReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectorReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_the_monthly_summary_and_breakdowns(): void
    {
        $this->seedFinancials();

        $report = app(DirectorReportService::class)->build(2026, 7, 2026, 6);

        $this->assertSame(1000.0, $report['currentMonth']['income']);
        $this->assertSame(600.0, $report['currentMonth']['subscriptionIncome']);
        $this->assertSame(600.0, $report['currentMonth']['subscriptionCash']);
        $this->assertSame(0.0, $report['currentMonth']['subscriptionInstapay']);
        $this->assertSame(400.0, $report['currentMonth']['otherIncome']);
        $this->assertSame(650.0, $report['currentMonth']['expenses']);
        $this->assertSame(500.0, $report['currentMonth']['salaryExpenses']);
        $this->assertSame(150.0, $report['currentMonth']['operatingExpenses']);
        $this->assertSame(350.0, $report['currentMonth']['net']);
        $this->assertSame(1, $report['currentMonth']['subscriptionCount']);
        $this->assertSame(1000.0, $report['currentMonth']['required']);
        $this->assertSame(600.0, $report['currentMonth']['collected']);
        $this->assertSame(100.0, $report['currentMonth']['discount']);
        $this->assertSame(300.0, $report['currentMonth']['arrears']);
        $this->assertSame(70.0, $report['currentMonth']['collectionRate']);
        $this->assertSame(2, $report['currentMonth']['activePlayers']);
        $this->assertSame(1, $report['currentMonth']['activeStaff']);

        $this->assertSame(70.0, $report['arrears']['collectionRate']);
        $this->assertSame(600.0, $report['arrears']['cashCollected']);
        $this->assertSame(0.0, $report['arrears']['instapayCollected']);
        $this->assertSame(1, $report['arrears']['unpaidCount']);

        $this->assertSame([
            ['key' => 'subscriptions_cash', 'label' => 'اشتراكات - كاش', 'amount' => 600.0, 'percent' => 60.0],
            ['key' => 'private', 'label' => 'حصص فردية (برايفيت)', 'amount' => 150.0, 'percent' => 15.0],
            ['key' => 'cafeteria', 'label' => 'الكافتيريا', 'amount' => 250.0, 'percent' => 25.0],
        ], $report['incomeSources']);

        $this->assertSame(76.9, $report['expenseStructure']['salaryPercent']);
        $this->assertSame(650.0, $report['expenseStructure']['total']);
        $this->assertSame([
            ['key' => 'academy_ops', 'label' => 'مصروفات الأكاديمية', 'amount' => 150.0, 'percent' => 23.1],
            ['key' => 'salaries', 'label' => 'رواتب', 'amount' => 500.0, 'percent' => 76.9],
        ], $report['expenseStructure']['items']);

        $this->assertTrue($report['payroll']['exists']);
        $this->assertSame('معتمد', $report['payroll']['status']);
        $this->assertSame('approved', $report['payroll']['status_value']);
        $this->assertSame(1, $report['payroll']['items_count']);
        $this->assertSame(540.0, $report['payroll']['net_total']);
        $this->assertSame(500.0, $report['payroll']['base_total']);
        $this->assertSame(50.0, $report['payroll']['bonus_total']);
        $this->assertSame(25.0, $report['payroll']['additions_total']);
        $this->assertSame(35.0, $report['payroll']['deductions_total']);

        $july = collect($report['yearlyTable']['rows'])->firstWhere('month', 7);

        $this->assertSame(1000.0, $july['income']);
        $this->assertSame(650.0, $july['expenses']);
        $this->assertSame(350.0, $july['net']);
        $this->assertSame(1000.0, $july['required']);
        $this->assertSame(600.0, $july['collected']);
        $this->assertSame(300.0, $july['arrears']);

        $this->assertSame(2350.0, $report['yearlyTable']['totals']['income']);
        $this->assertSame(950.0, $report['yearlyTable']['totals']['expenses']);
        $this->assertSame(1400.0, $report['yearlyTable']['totals']['net']);
        $this->assertSame(2400.0, $report['yearlyTable']['totals']['required']);
        $this->assertSame(1800.0, $report['yearlyTable']['totals']['collected']);
        $this->assertSame(500.0, $report['yearlyTable']['totals']['arrears']);

        $this->assertSame(1000.0, $report['monthComparison']['current']['income']);
        $this->assertSame(450.0, $report['monthComparison']['compare']['income']);
        $this->assertSame(550.0, $report['monthComparison']['delta']['income']);
        $this->assertSame(550.0, $report['monthComparison']['delta']['expenses']);
    }

    public function test_it_handles_months_without_data(): void
    {
        $report = app(DirectorReportService::class)->build(2026, 7, 2026, 6);

        $this->assertSame(0.0, $report['currentMonth']['income']);
        $this->assertSame(0.0, $report['currentMonth']['expenses']);
        $this->assertSame(0.0, $report['currentMonth']['net']);
        $this->assertSame(0.0, $report['currentMonth']['collectionRate']);
        $this->assertSame([], $report['incomeSources']);
        $this->assertSame([], $report['expenseStructure']['items']);
        $this->assertSame(0.0, $report['expenseStructure']['salaryPercent']);
        $this->assertFalse($report['payroll']['exists']);
        $this->assertSame('لا يوجد كشف', $report['payroll']['status']);
        $this->assertSame(0, $report['payroll']['items_count']);
        $this->assertSame(0.0, $report['yearlyTable']['totals']['income']);
        $this->assertSame(0.0, $report['yearlyTable']['totals']['expenses']);
    }

    public function test_it_allocates_subscription_income_to_the_target_month(): void
    {
        $team = Team::create(['name' => 'فريق', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة',
            'default_fee' => 1000,
        ]);

        $player = Player::create([
            'full_name' => 'لاعب',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $december = Subscription::create([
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
            'subscription_id' => $december->id,
            'amount' => 600,
            'paid_at' => '2026-11-20',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $december->id,
            'amount' => 300,
            'paid_at' => '2027-01-15',
        ]);

        $report = app(DirectorReportService::class)->build(2026, 12, 2026, 11);
        $decemberRow = collect($report['yearlyTable']['rows'])->firstWhere('month', 12);

        $this->assertSame(900.0, $report['currentMonth']['subscriptionIncome']);
        $this->assertSame(900.0, $report['currentMonth']['income']);
        $this->assertSame(900.0, $decemberRow['income']);

        $november = app(DirectorReportService::class)->build(2026, 11, 2026, 10);
        $january = app(DirectorReportService::class)->build(2027, 1, 2026, 12);

        $this->assertSame(0.0, $november['currentMonth']['subscriptionIncome']);
        $this->assertSame(0.0, $january['currentMonth']['subscriptionIncome']);
    }

    public function test_expense_structure_lists_the_requested_categories_in_order(): void
    {
        $amounts = [
            ExpenseCategory::AcademyOps->value => 100,
            ExpenseCategory::Cafeteria->value => 80,
            ExpenseCategory::Salaries->value => 200,
            ExpenseCategory::Utilities->value => 60,
            ExpenseCategory::Private->value => 40,
            ExpenseCategory::Advances->value => 20,
            ExpenseCategory::Other->value => 10,
        ];

        foreach ($amounts as $category => $amount) {
            Expense::create([
                'category' => $category,
                'amount' => $amount,
                'expense_date' => '2026-07-15',
            ]);
        }

        $structure = app(DirectorReportService::class)->expenseStructure(2026, 7);

        $this->assertSame(array_keys($amounts), array_column($structure['items'], 'key'));
        $this->assertSame(510.0, $structure['total']);
        $this->assertSame(39.2, $structure['salaryPercent']);
        $this->assertSame(
            ExpenseCategory::Utilities->getLabel(),
            collect($structure['items'])->firstWhere('key', ExpenseCategory::Utilities->value)['label'],
        );
    }

    public function test_it_allocates_expenses_to_the_target_month(): void
    {
        Expense::create([
            'category' => ExpenseCategory::Utilities,
            'amount' => 500,
            'expense_date' => '2026-11-30',
            'target_year' => 2026,
            'target_month' => 12,
        ]);

        Expense::create([
            'category' => ExpenseCategory::AcademyOps,
            'amount' => 200,
            'expense_date' => '2026-12-10',
            'target_year' => 2027,
            'target_month' => 1,
        ]);

        $december = app(DirectorReportService::class)->build(2026, 12, 2026, 11);
        $january = app(DirectorReportService::class)->build(2027, 1, 2026, 12);

        $this->assertSame(500.0, $december['currentMonth']['expenses']);
        $this->assertSame(0.0, $december['monthComparison']['compare']['expenses']);
        $this->assertSame(500.0, $december['expenseStructure']['total']);
        $this->assertSame(ExpenseCategory::Utilities->value, $december['expenseStructure']['items'][0]['key']);
        $this->assertSame(500.0, collect($december['yearlyTable']['rows'])->firstWhere('month', 12)['expenses']);

        $this->assertSame(200.0, $january['currentMonth']['expenses']);
        $this->assertSame(200.0, collect($january['yearlyTable']['rows'])->firstWhere('month', 1)['expenses']);
    }

    public function test_overdue_subscription_count_only_includes_active_players(): void
    {
        $team = Team::create(['name' => 'Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Group',
            'default_fee' => 1000,
        ]);

        $figures = [
            PlayerStatus::Active->value => ['required' => 1000, 'paid' => 600, 'discount' => 100, 'arrears' => 300],
            PlayerStatus::Suspended->value => ['required' => 500, 'paid' => 200, 'discount' => 0, 'arrears' => 300],
            PlayerStatus::Expired->value => ['required' => 400, 'paid' => 100, 'discount' => 0, 'arrears' => 300],
        ];

        foreach ($figures as $status => $amounts) {
            $player = Player::create([
                'full_name' => 'Player '.$status,
                'guardian_phone' => '01100000'.$status,
                'training_group_id' => $group->id,
                'status' => $status,
            ]);

            $subscription = Subscription::create([
                'player_id' => $player->id,
                'training_group_id' => $group->id,
                'year' => 2026,
                'month' => 7,
                'required_amount' => $amounts['required'],
                'paid_amount' => $amounts['paid'],
                'discount_amount' => $amounts['discount'],
                'arrears_amount' => $amounts['arrears'],
            ]);

            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'amount' => $amounts['paid'],
                'paid_at' => '2026-07-10',
            ]);
        }

        $report = app(DirectorReportService::class)->build(2026, 7, 2026, 6);
        $july = collect($report['yearlyTable']['rows'])->firstWhere('month', 7);

        $this->assertSame(1, $report['arrears']['unpaidCount']);
        $this->assertSame(1, $report['currentMonth']['subscriptionCount']);
        $this->assertSame(1000.0, $report['currentMonth']['required']);
        $this->assertSame(600.0, $report['currentMonth']['collected']);
        $this->assertSame(100.0, $report['currentMonth']['discount']);
        $this->assertSame(300.0, $report['currentMonth']['arrears']);
        $this->assertSame(70.0, $report['currentMonth']['collectionRate']);
        $this->assertSame(600.0, $report['currentMonth']['subscriptionIncome']);
        $this->assertSame(600.0, $report['currentMonth']['subscriptionCash']);
        $this->assertSame(0.0, $report['currentMonth']['subscriptionInstapay']);
        $this->assertSame(600.0, $report['currentMonth']['income']);
        $this->assertSame(600.0, $report['currentMonth']['net']);

        $this->assertSame(1, $report['arrears']['subscriptionCount']);
        $this->assertSame(1000.0, $report['arrears']['required']);
        $this->assertSame(600.0, $report['arrears']['collected']);
        $this->assertSame(100.0, $report['arrears']['discount']);
        $this->assertSame(300.0, $report['arrears']['arrears']);

        $this->assertSame(600.0, $july['income']);
        $this->assertSame(1000.0, $july['required']);
        $this->assertSame(600.0, $july['collected']);
        $this->assertSame(100.0, $july['discount']);
        $this->assertSame(300.0, $july['arrears']);

        $this->assertSame(600.0, $report['yearlyTable']['totals']['income']);
        $this->assertSame(1000.0, $report['yearlyTable']['totals']['required']);
        $this->assertSame(600.0, $report['yearlyTable']['totals']['collected']);
        $this->assertSame(100.0, $report['yearlyTable']['totals']['discount']);
        $this->assertSame(300.0, $report['yearlyTable']['totals']['arrears']);

        $this->assertSame([
            ['key' => 'subscriptions_cash', 'label' => 'اشتراكات - كاش', 'amount' => 600.0, 'percent' => 100.0],
        ], $report['incomeSources']);
    }

    public function test_subscription_method_totals_only_include_active_players(): void
    {
        $team = Team::create(['name' => 'Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Group',
            'default_fee' => 1000,
        ]);

        foreach ([
            [PlayerStatus::Active, 300, PaymentMethod::Cash, 200, PaymentMethod::InstaPay],
            [PlayerStatus::Suspended, 100, PaymentMethod::Cash, 800, PaymentMethod::InstaPay],
        ] as [$status, $cash, $cashMethod, $instapay, $instapayMethod]) {
            $player = Player::create([
                'full_name' => 'Player '.$status->value,
                'guardian_phone' => '01100000'.$status->value,
                'training_group_id' => $group->id,
                'status' => $status,
            ]);

            $subscription = Subscription::create([
                'player_id' => $player->id,
                'training_group_id' => $group->id,
                'year' => 2026,
                'month' => 7,
                'required_amount' => $cash + $instapay,
                'paid_amount' => $cash + $instapay,
                'discount_amount' => 0,
                'arrears_amount' => 0,
            ]);

            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'amount' => $cash,
                'payment_method' => $cashMethod,
                'paid_at' => '2026-07-10',
            ]);

            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'amount' => $instapay,
                'payment_method' => $instapayMethod,
                'paid_at' => '2026-07-20',
            ]);
        }

        $report = app(DirectorReportService::class)->build(2026, 7, 2026, 6);

        $this->assertSame(500.0, $report['currentMonth']['subscriptionIncome']);
        $this->assertSame(300.0, $report['currentMonth']['subscriptionCash']);
        $this->assertSame(200.0, $report['currentMonth']['subscriptionInstapay']);
        $this->assertSame(300.0, $report['arrears']['cashCollected']);
        $this->assertSame(200.0, $report['arrears']['instapayCollected']);

        $this->assertSame([
            ['key' => 'subscriptions_cash', 'label' => 'اشتراكات - كاش', 'amount' => 300.0, 'percent' => 60.0],
            ['key' => 'subscriptions_instapay', 'label' => 'اشتراكات - إنستاباي', 'amount' => 200.0, 'percent' => 40.0],
        ], $report['incomeSources']);
    }

    private function seedFinancials(): void
    {
        $team = Team::create(['name' => 'فريق', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة',
            'default_fee' => 1000,
        ]);

        $active = Player::create([
            'full_name' => 'لاعب نشط',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        Player::create([
            'full_name' => 'لاعب نشط آخر',
            'guardian_phone' => '01100000001',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        Player::create([
            'full_name' => 'لاعب موقوف',
            'guardian_phone' => '01100000002',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Suspended,
        ]);

        $staff = Staff::create([
            'name' => 'مدرب',
            'base_salary' => 500,
            'is_active' => true,
        ]);

        $july = Subscription::create([
            'player_id' => $active->id,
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
            'player_id' => $active->id,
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
            'player_id' => $active->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 8,
            'required_amount' => 900,
            'paid_amount' => 800,
            'discount_amount' => 0,
            'arrears_amount' => 100,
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
            'type' => RevenueType::Private,
            'amount' => 150,
            'revenue_date' => '2026-07-20',
        ]);

        Revenue::create([
            'type' => RevenueType::Other,
            'amount' => 100,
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
            'bonus' => 50,
            'other_additions' => 25,
            'advances' => 20,
            'cafeteria_deduction' => 10,
            'month_days' => 30,
            'attended_days' => 30,
            'absence_days' => 0,
            'absence_deduction' => 0,
            'other_deductions' => 5,
            'net_salary' => 540,
        ]);
    }
}
