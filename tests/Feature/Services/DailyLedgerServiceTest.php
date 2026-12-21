<?php

namespace Tests\Feature\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\PlayerStatus;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\Player;
use App\Models\Revenue;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Services\DailyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyLedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_aggregates_income_and_expenses_per_day(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);

        $player = Player::create([
            'full_name' => 'لاعب اختبار',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $subscription = Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 12,
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 200,
            'paid_at' => '2026-12-05',
        ]);

        Revenue::create([
            'type' => RevenueType::Cafeteria,
            'amount' => 50,
            'revenue_date' => '2026-12-05',
        ]);

        Expense::create([
            'category' => ExpenseCategory::AcademyOps,
            'amount' => 100,
            'expense_date' => '2026-12-05',
        ]);

        Expense::create([
            'category' => ExpenseCategory::Other,
            'amount' => 30,
            'expense_date' => '2026-12-06',
        ]);

        Revenue::create([
            'type' => RevenueType::Other,
            'amount' => 999,
            'revenue_date' => '2027-01-01',
        ]);

        $days = app(DailyLedgerService::class)->forMonth(2026, 12);

        $this->assertCount(31, $days);

        $day5 = $days->firstWhere('day', 5);
        $this->assertSame(200.0, $day5['subscription_income']);
        $this->assertSame(0.0, $day5['private_income']);
        $this->assertSame(50.0, $day5['cafeteria_income']);
        $this->assertSame(0.0, $day5['other_income']);
        $this->assertSame(250.0, $day5['income']);
        $this->assertSame(100.0, $day5['expenses']);
        $this->assertSame(150.0, $day5['net']);

        $day6 = $days->firstWhere('day', 6);
        $this->assertSame(0.0, $day6['income']);
        $this->assertSame(30.0, $day6['expenses']);
        $this->assertSame(-30.0, $day6['net']);
    }

    public function test_it_splits_income_by_revenue_type_per_day(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 120,
            'payment_method' => PaymentMethod::Cash,
            'paid_at' => '2026-12-05',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 80,
            'payment_method' => PaymentMethod::InstaPay,
            'paid_at' => '2026-12-05',
        ]);

        Revenue::create([
            'type' => RevenueType::Private,
            'amount' => 150,
            'revenue_date' => '2026-12-05',
        ]);

        Revenue::create([
            'type' => RevenueType::Cafeteria,
            'amount' => 100,
            'revenue_date' => '2026-12-05',
        ]);

        Revenue::create([
            'type' => RevenueType::Other,
            'amount' => 50,
            'revenue_date' => '2026-12-05',
        ]);

        $day5 = app(DailyLedgerService::class)->forMonth(2026, 12)->firstWhere('day', 5);

        $this->assertSame(200.0, $day5['subscription_income']);
        $this->assertSame(120.0, $day5['subscription_cash']);
        $this->assertSame(80.0, $day5['subscription_instapay']);
        $this->assertSame(150.0, $day5['private_income']);
        $this->assertSame(100.0, $day5['cafeteria_income']);
        $this->assertSame(50.0, $day5['other_income']);
        $this->assertSame(500.0, $day5['income']);
    }

    public function test_it_builds_income_and_expense_breakdowns(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 600,
            'paid_at' => '2026-11-20',
        ]);

        Revenue::create([
            'type' => RevenueType::Private,
            'amount' => 150,
            'revenue_date' => '2026-12-05',
        ]);

        Revenue::create([
            'type' => RevenueType::Cafeteria,
            'amount' => 100,
            'revenue_date' => '2026-12-06',
        ]);

        Revenue::create([
            'type' => RevenueType::Other,
            'amount' => 50,
            'revenue_date' => '2026-12-07',
        ]);

        foreach ([
            ExpenseCategory::AcademyOps->value => 100,
            ExpenseCategory::Cafeteria->value => 80,
            ExpenseCategory::Utilities->value => 60,
            ExpenseCategory::Salaries->value => 200,
            ExpenseCategory::Private->value => 40,
            ExpenseCategory::Advances->value => 20,
            ExpenseCategory::Other->value => 10,
        ] as $category => $amount) {
            Expense::create([
                'category' => $category,
                'amount' => $amount,
                'expense_date' => '2026-12-10',
                'target_year' => 2026,
                'target_month' => 12,
            ]);
        }

        $breakdown = app(DailyLedgerService::class)->breakdown(2026, 12);

        $this->assertSame([
            ['key' => 'subscriptions_cash', 'label' => 'اشتراكات - كاش', 'amount' => 600.0],
            ['key' => 'subscriptions_instapay', 'label' => 'اشتراكات - إنستاباي', 'amount' => 0.0],
            ['key' => 'private', 'label' => 'حصص فردية (برايفيت)', 'amount' => 150.0],
            ['key' => 'cafeteria', 'label' => 'مبيعات الكافتيريا', 'amount' => 100.0],
            ['key' => 'other', 'label' => 'أخرى', 'amount' => 50.0],
        ], $breakdown['income']);

        $this->assertSame([
            ['key' => 'academy_ops', 'label' => ExpenseCategory::AcademyOps->getLabel(), 'amount' => 100.0],
            ['key' => 'cafeteria', 'label' => ExpenseCategory::Cafeteria->getLabel(), 'amount' => 80.0],
            ['key' => 'utilities', 'label' => 'تكاليف ثابتة (إيجار ومياه وكهرباء)', 'amount' => 60.0],
            ['key' => 'salaries', 'label' => ExpenseCategory::Salaries->getLabel(), 'amount' => 200.0],
            ['key' => 'other', 'label' => 'أخرى (برايفيت، سلف)', 'amount' => 70.0],
        ], $breakdown['expenses']);
    }

    public function test_it_always_includes_a_salary_row_in_the_expense_breakdown(): void
    {
        $breakdown = app(DailyLedgerService::class)->breakdown(2026, 12);

        $this->assertCount(4, $breakdown['income']);
        $this->assertCount(4, $breakdown['expenses']);
        $this->assertSame(
            0.0,
            collect($breakdown['expenses'])->firstWhere('key', ExpenseCategory::Salaries->value)['amount'],
        );
    }

    public function test_it_allocates_expenses_to_the_target_month_regardless_of_payment_date(): void
    {
        Expense::create([
            'category' => ExpenseCategory::Utilities,
            'amount' => 500,
            'expense_date' => '2026-11-30',
            'target_year' => 2026,
            'target_month' => 12,
        ]);

        Expense::create([
            'category' => ExpenseCategory::Other,
            'amount' => 300,
            'expense_date' => '2027-01-02',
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

        $december = app(DailyLedgerService::class)->forMonth(2026, 12);
        $november = app(DailyLedgerService::class)->forMonth(2026, 11);
        $january = app(DailyLedgerService::class)->forMonth(2027, 1);

        $this->assertCount(33, $december);
        $this->assertSame('before', $december->first()['type']);
        $this->assertSame('مصروفات مسجلة قبل بداية الشهر', $december->first()['label']);
        $this->assertSame(500.0, $december->first()['expenses']);
        $this->assertSame(-500.0, $december->first()['net']);
        $this->assertSame('after', $december->last()['type']);
        $this->assertSame('مصروفات مسجلة بعد نهاية الشهر', $december->last()['label']);
        $this->assertSame(300.0, $december->last()['expenses']);
        $this->assertSame(800.0, $december->sum('expenses'));
        $this->assertSame(0.0, $november->sum('expenses'));
        $this->assertSame(200.0, $january->sum('expenses'));
    }

    public function test_it_nets_pre_month_expenses_against_pre_month_subscription_income(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 600,
            'paid_at' => '2026-11-20',
        ]);

        Expense::create([
            'category' => ExpenseCategory::Utilities,
            'amount' => 50,
            'expense_date' => '2026-11-30',
            'target_year' => 2026,
            'target_month' => 12,
        ]);

        $december = app(DailyLedgerService::class)->forMonth(2026, 12);
        $before = $december->first();

        $this->assertCount(32, $december);
        $this->assertSame('before', $before['type']);
        $this->assertSame('اشتراكات ومصروفات قبل بداية الشهر', $before['label']);
        $this->assertSame(600.0, $before['subscription_income']);
        $this->assertSame(600.0, $before['income']);
        $this->assertSame(50.0, $before['expenses']);
        $this->assertSame(550.0, $before['net']);
    }

    public function test_it_nets_post_month_expenses_against_post_month_subscription_income(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 300,
            'paid_at' => '2027-01-15',
        ]);

        Expense::create([
            'category' => ExpenseCategory::Utilities,
            'amount' => 30,
            'expense_date' => '2027-01-05',
            'target_year' => 2026,
            'target_month' => 12,
        ]);

        $december = app(DailyLedgerService::class)->forMonth(2026, 12);
        $after = $december->last();

        $this->assertCount(32, $december);
        $this->assertSame('after', $after['type']);
        $this->assertSame('اشتراكات ومصروفات بعد نهاية الشهر', $after['label']);
        $this->assertSame(300.0, $after['subscription_income']);
        $this->assertSame(300.0, $after['income']);
        $this->assertSame(30.0, $after['expenses']);
        $this->assertSame(270.0, $after['net']);
    }

    public function test_it_returns_only_the_days_of_the_selected_month(): void
    {
        $days = app(DailyLedgerService::class)->forMonth(2026, 2);

        $this->assertCount(28, $days);
        $this->assertSame(1, $days->first()['day']);
        $this->assertSame(28, $days->last()['day']);
    }

    public function test_it_allocates_prepaid_and_late_payments_to_the_target_month(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 600,
            'paid_at' => '2026-11-20',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 100,
            'paid_at' => '2026-12-05',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 300,
            'paid_at' => '2027-01-15',
        ]);

        $days = app(DailyLedgerService::class)->forMonth(2026, 12);

        $this->assertCount(33, $days);
        $this->assertSame('before', $days->first()['type']);
        $this->assertSame('اشتراكات محصلة قبل بداية الشهر', $days->first()['label']);
        $this->assertSame(600.0, $days->first()['subscription_income']);
        $this->assertSame(0.0, $days->first()['private_income']);
        $this->assertSame(0.0, $days->first()['cafeteria_income']);
        $this->assertSame(600.0, $days->first()['income']);
        $this->assertSame('after', $days->last()['type']);
        $this->assertSame('متأخرات محصلة بعد نهاية الشهر', $days->last()['label']);
        $this->assertSame(300.0, $days->last()['subscription_income']);
        $this->assertSame(300.0, $days->last()['income']);
        $this->assertSame(100.0, $days->firstWhere('day', 5)['income']);
        $this->assertSame(1000.0, $days->sum('income'));
    }

    public function test_it_excludes_target_month_payments_from_other_months(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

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

        $november = app(DailyLedgerService::class)->forMonth(2026, 11);
        $january = app(DailyLedgerService::class)->forMonth(2027, 1);

        $this->assertSame(0.0, $november->sum('income'));
        $this->assertSame(0.0, $january->sum('income'));
        $this->assertFalse($november->contains(fn (array $row): bool => $row['type'] !== 'day'));
        $this->assertFalse($january->contains(fn (array $row): bool => $row['type'] !== 'day'));
    }

    public function test_it_allocates_a_future_month_payment_to_the_target_month(): void
    {
        $subscription = $this->createSubscription(2027, 1, 500);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 500,
            'paid_at' => '2026-12-20',
        ]);

        $december = app(DailyLedgerService::class)->forMonth(2026, 12);
        $january = app(DailyLedgerService::class)->forMonth(2027, 1);

        $this->assertSame(0.0, $december->sum('income'));
        $this->assertCount(31, $december);
        $this->assertSame('before', $january->first()['type']);
        $this->assertSame(500.0, $january->first()['income']);
        $this->assertSame(500.0, $january->sum('income'));
    }

    public function test_it_splits_prepaid_and_late_subscription_payments_by_method(): void
    {
        $subscription = $this->createSubscription(2026, 12, 1000);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 600,
            'payment_method' => PaymentMethod::InstaPay,
            'paid_at' => '2026-11-20',
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'amount' => 300,
            'payment_method' => PaymentMethod::Cash,
            'paid_at' => '2027-01-15',
        ]);

        $days = app(DailyLedgerService::class)->forMonth(2026, 12);
        $before = $days->first();
        $after = $days->last();

        $this->assertSame('before', $before['type']);
        $this->assertSame(0.0, $before['subscription_cash']);
        $this->assertSame(600.0, $before['subscription_instapay']);
        $this->assertSame(600.0, $before['subscription_income']);

        $this->assertSame('after', $after['type']);
        $this->assertSame(300.0, $after['subscription_cash']);
        $this->assertSame(0.0, $after['subscription_instapay']);
        $this->assertSame(300.0, $after['subscription_income']);

        $breakdown = collect(app(DailyLedgerService::class)->breakdown(2026, 12)['income'])->keyBy('key');

        $this->assertSame(300.0, $breakdown['subscriptions_cash']['amount']);
        $this->assertSame(600.0, $breakdown['subscriptions_instapay']['amount']);
    }

    private function createSubscription(int $year, int $month, float $required): Subscription
    {
        $team = Team::create([
            'name' => 'فريق '.$year.'-'.$month,
            'is_active' => true,
        ]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة '.$year.'-'.$month,
            'default_fee' => $required,
        ]);

        $player = Player::create([
            'full_name' => 'لاعب '.$year.'-'.$month,
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        return Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $group->id,
            'year' => $year,
            'month' => $month,
            'required_amount' => $required,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => $required,
        ]);
    }
}
