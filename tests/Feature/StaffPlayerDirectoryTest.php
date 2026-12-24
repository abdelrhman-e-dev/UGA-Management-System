<?php

namespace Tests\Feature;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TrainingGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StaffPlayerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_player_directory_without_amounts(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Team One');
        $group = $this->createGroup($team);

        $paid = $this->createPlayer($group, 'Paid Player', '01011111111');
        $this->createSubscription($paid, 2026, 12, '1234.56', '1234.56');

        $unpaid = $this->createPlayer($group, 'Partial Player', '01022222222');
        $this->createSubscription($unpaid, 2026, 12, '987.65', '100');

        $this->get('/staff/players')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('بيانات اللاعبين')
            ->assertSee('مدفوع')
            ->assertSee('غير مدفوع')
            ->assertSee('Paid Player')
            ->assertSee('Partial Player')
            ->assertSee('Team One')
            ->assertSee('01011111111')
            ->assertSee('01022222222')
            ->assertSee('name="robots" content="noindex, nofollow"', false)
            ->assertSeeInOrder(['اسم اللاعب', 'الفريق', 'حالة السداد', 'هاتف ولي الأمر'])
            ->assertDontSee('1234.56')
            ->assertDontSee('1,234.56')
            ->assertDontSee('987.65')
            ->assertDontSee('887.65')
            ->assertDontSee('قيمة الاشتراك');
    }

    public function test_all_player_statuses_are_listed_and_partial_or_missing_subscriptions_are_unpaid(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Team Statuses');
        $group = $this->createGroup($team);

        $activePaid = $this->createPlayer($group, 'Active Paid', '01010000001');
        $this->createSubscription($activePaid, 2026, 12, 500, 500);

        $suspendedPaid = $this->createPlayer($group, 'Suspended Paid', '01010000002', PlayerStatus::Suspended);
        $this->createSubscription($suspendedPaid, 2026, 12, 500, 500);

        $activePartial = $this->createPlayer($group, 'Active Partial', '01010000003');
        $this->createSubscription($activePartial, 2026, 12, 500, 100);

        $expiredNoSubscription = $this->createPlayer($group, 'Expired No Subscription', '01010000004', PlayerStatus::Expired);

        $this->get('/staff/players')
            ->assertOk()
            ->assertSee('Active Paid')
            ->assertSee('Suspended Paid')
            ->assertSee('Active Partial')
            ->assertSee('Expired No Subscription')
            ->assertSeeInOrder(['Active Paid', 'Team Statuses', 'status-badge paid">مدفوع', '01010000001'], false)
            ->assertSeeInOrder(['Suspended Paid', 'status-badge paid">مدفوع', '01010000002'], false)
            ->assertSeeInOrder(['Active Partial', 'status-badge unpaid">غير مدفوع', '01010000003'], false)
            ->assertSeeInOrder(['Expired No Subscription', 'status-badge unpaid">غير مدفوع', '01010000004'], false);
    }

    public function test_unpaid_filter_uses_current_month_fully_paid_status(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Team Current Month');
        $group = $this->createGroup($team);

        $discountedPaid = $this->createPlayer($group, 'Discounted Paid');
        $this->createSubscription($discountedPaid, 2026, 12, 500, 400, 100);

        $discountOnlyPaid = $this->createPlayer($group, 'Discount Only Paid');
        $this->createSubscription($discountOnlyPaid, 2026, 12, 500, 0, 500);

        $overpaid = $this->createPlayer($group, 'Overpaid Player');
        $this->createSubscription($overpaid, 2026, 12, 500, 600);

        $partialCurrent = $this->createPlayer($group, 'Partial Current Player');
        $this->createSubscription($partialCurrent, 2026, 12, 500, 100);

        $previousMonthOnly = $this->createPlayer($group, 'Previous Month Only Paid');
        $this->createSubscription($previousMonthOnly, 2026, 11, 500, 500);

        $this->get('/staff/players?unpaid=1')
            ->assertOk()
            ->assertSee('Partial Current Player')
            ->assertSee('Previous Month Only Paid')
            ->assertDontSee('Discounted Paid')
            ->assertDontSee('Discount Only Paid')
            ->assertDontSee('Overpaid Player');
    }

    public function test_search_matches_player_name_or_team_name(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $lions = $this->createTeam('Lions Squad');
        $tigers = $this->createTeam('Tigers Squad');
        $lionsGroup = $this->createGroup($lions);
        $tigersGroup = $this->createGroup($tigers);

        $this->createPlayer($lionsGroup, 'Omar Hassan');
        $this->createPlayer($tigersGroup, 'Ali Mohamed');

        $this->get('/staff/players?q=Lions')
            ->assertOk()
            ->assertSee('Omar Hassan')
            ->assertDontSee('Ali Mohamed');

        $this->get('/staff/players?q=Ali')
            ->assertOk()
            ->assertSee('Ali Mohamed')
            ->assertDontSee('Omar Hassan');
    }

    public function test_team_and_unpaid_filters_can_be_used_together(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $firstTeam = $this->createTeam('First Team');
        $secondTeam = $this->createTeam('Second Team');
        $firstGroup = $this->createGroup($firstTeam);
        $secondGroup = $this->createGroup($secondTeam);

        $paidFirst = $this->createPlayer($firstGroup, 'Paid First');
        $this->createSubscription($paidFirst, 2026, 12, 500, 500);

        $unpaidFirst = $this->createPlayer($firstGroup, 'Unpaid First');
        $this->createSubscription($unpaidFirst, 2026, 12, 500, 100);

        $unpaidSecond = $this->createPlayer($secondGroup, 'Unpaid Second');

        $this->get('/staff/players?team='.$firstTeam->id)
            ->assertOk()
            ->assertSee('Paid First')
            ->assertSee('Unpaid First')
            ->assertDontSee('Unpaid Second');

        $this->get('/staff/players?unpaid=1')
            ->assertOk()
            ->assertSee('Unpaid First')
            ->assertSee('Unpaid Second')
            ->assertDontSee('Paid First');

        $this->get('/staff/players?team='.$firstTeam->id.'&unpaid=1')
            ->assertOk()
            ->assertSee('Unpaid First')
            ->assertDontSee('Paid First')
            ->assertDontSee('Unpaid Second');
    }

    public function test_pagination_preserves_search_team_and_unpaid_filters(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12));

        $team = $this->createTeam('Pagination Team');
        $group = $this->createGroup($team);

        foreach (range(1, 26) as $index) {
            $this->createPlayer($group, sprintf('Pagination Player %02d', $index));
        }

        $query = http_build_query([
            'q' => 'Pagination',
            'team' => $team->id,
            'unpaid' => 1,
        ]);

        $this->get('/staff/players?'.$query)
            ->assertOk()
            ->assertSee('Pagination Player 01')
            ->assertDontSee('Pagination Player 26')
            ->assertSee('page=2', false)
            ->assertSee('q=Pagination', false)
            ->assertSee('team='.$team->id, false)
            ->assertSee('unpaid=1', false);

        $this->get('/staff/players?'.$query.'&page=2')
            ->assertOk()
            ->assertSee('Pagination Player 26')
            ->assertDontSee('Pagination Player 01');
    }

    private function createTeam(string $name): Team
    {
        return Team::create([
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function createGroup(Team $team, string $name = 'Group'): TrainingGroup
    {
        return TrainingGroup::create([
            'team_id' => $team->id,
            'name' => $name,
            'default_fee' => 500,
        ]);
    }

    private function createPlayer(
        TrainingGroup $group,
        string $name,
        string $guardianPhone = '01000000000',
        PlayerStatus $status = PlayerStatus::Active,
    ): Player {
        return Player::create([
            'full_name' => $name,
            'guardian_phone' => $guardianPhone,
            'training_group_id' => $group->id,
            'status' => $status,
        ]);
    }

    private function createSubscription(
        Player $player,
        int $year,
        int $month,
        string|float|int $required,
        string|float|int $paid,
        string|float|int $discount = 0,
    ): Subscription {
        $arrears = bcsub(bcsub((string) $required, (string) $paid, 2), (string) $discount, 2);

        return Subscription::create([
            'player_id' => $player->id,
            'training_group_id' => $player->training_group_id,
            'year' => $year,
            'month' => $month,
            'required_amount' => $required,
            'paid_amount' => $paid,
            'discount_amount' => $discount,
            'arrears_amount' => $arrears,
        ]);
    }
}
