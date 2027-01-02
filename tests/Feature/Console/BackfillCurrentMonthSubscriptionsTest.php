<?php

namespace Tests\Feature\Console;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TrainingGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BackfillCurrentMonthSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_backfills_only_missing_current_month_subscriptions(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $team = Team::create(['name' => 'Backfill Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Backfill Group',
            'default_fee' => 500,
        ]);

        $missing = Player::create([
            'full_name' => 'Missing Subscription Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $existing = Player::create([
            'full_name' => 'Existing Subscription Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $existingSubscription = Subscription::create([
            'player_id' => $existing->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 300,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 300,
        ]);

        $withoutGroup = Player::create([
            'full_name' => 'No Group Player',
            'status' => PlayerStatus::Active,
        ]);

        $expired = Player::create([
            'full_name' => 'Expired Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Expired,
        ]);

        $suspended = Player::create([
            'full_name' => 'Suspended Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Suspended,
        ]);

        $this->artisan('subscriptions:backfill-current-month')
            ->assertExitCode(0);

        $this->assertDatabaseHas('subscriptions', [
            'player_id' => $missing->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 7,
            'required_amount' => 500,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 500,
            'payment_date' => null,
        ]);

        $existingSubscription->refresh();

        $this->assertSame('300.00', $existingSubscription->required_amount);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $withoutGroup->id]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $expired->id]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $suspended->id]);
        $this->assertDatabaseCount('subscriptions', 2);
    }

    public function test_dry_run_does_not_write_subscriptions(): void
    {
        $this->travelTo(Carbon::create(2026, 7, 15, 12));

        $team = Team::create(['name' => 'Dry Run Team', 'is_active' => true]);
        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Dry Run Group',
            'default_fee' => 500,
        ]);

        Player::create([
            'full_name' => 'Dry Run Player',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $this->artisan('subscriptions:backfill-current-month', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertDatabaseCount('subscriptions', 0);
    }
}
