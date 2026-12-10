<?php

namespace Tests\Feature\Services;

use App\Enums\ExpenseCategory;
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

        $days = (new DailyLedgerService)->forMonth(2026, 12);

        $this->assertCount(31, $days);

        $day5 = $days->firstWhere('day', 5);
        $this->assertSame(250.0, $day5['income']);
        $this->assertSame(100.0, $day5['expenses']);
        $this->assertSame(150.0, $day5['net']);

        $day6 = $days->firstWhere('day', 6);
        $this->assertSame(0.0, $day6['income']);
        $this->assertSame(30.0, $day6['expenses']);
        $this->assertSame(-30.0, $day6['net']);
    }

    public function test_it_returns_only_the_days_of_the_selected_month(): void
    {
        $days = (new DailyLedgerService)->forMonth(2026, 2);

        $this->assertCount(28, $days);
        $this->assertSame(1, $days->first()['day']);
        $this->assertSame(28, $days->last()['day']);
    }
}
