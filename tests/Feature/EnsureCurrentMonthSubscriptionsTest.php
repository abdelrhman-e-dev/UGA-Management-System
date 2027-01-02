<?php

namespace Tests\Feature;

use App\Enums\PlayerStatus;
use App\Enums\UserRole;
use App\Models\DirectorSetting;
use App\Models\Player;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EnsureCurrentMonthSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::create(2026, 8, 1, 9));
    }

    public function test_admin_pages_create_missing_current_month_subscriptions_for_active_players(): void
    {
        $group = $this->makeGroup();
        $active = $this->makePlayer($group, PlayerStatus::Active);
        $suspended = $this->makePlayer($group, PlayerStatus::Suspended);
        $expired = $this->makePlayer($group, PlayerStatus::Expired);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get('/admin')
            ->assertOk();

        $this->assertDatabaseHas('subscriptions', [
            'player_id' => $active->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 8,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
        ]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $suspended->id]);
        $this->assertDatabaseMissing('subscriptions', ['player_id' => $expired->id]);

        $this->get('/admin')->assertOk();

        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_director_report_creates_missing_current_month_subscriptions_for_active_players(): void
    {
        DirectorSetting::current()->update([
            'access_password' => Hash::make('director123'),
        ]);

        $group = $this->makeGroup();
        $active = $this->makePlayer($group, PlayerStatus::Active);

        $this->post('/director-report/login', [
            'password' => 'director123',
        ])->assertRedirect('/director-report');

        $this->get('/director-report')->assertOk();

        $this->assertDatabaseHas('subscriptions', [
            'player_id' => $active->id,
            'training_group_id' => $group->id,
            'year' => 2026,
            'month' => 8,
            'required_amount' => 750,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'arrears_amount' => 750,
        ]);
    }

    private function makeGroup(): TrainingGroup
    {
        $team = Team::create(['name' => 'Middleware Team', 'is_active' => true]);

        return TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'Middleware Group',
            'default_fee' => 750,
        ]);
    }

    private function makePlayer(TrainingGroup $group, PlayerStatus $status): Player
    {
        return Player::create([
            'full_name' => 'Middleware '.$status->value.' Player',
            'training_group_id' => $group->id,
            'status' => $status,
        ]);
    }
}
