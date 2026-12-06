<?php

namespace Tests\Feature\Filament;

use App\Enums\PlayerStatus;
use App\Enums\UserRole;
use App\Models\Player;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_players_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);

        $player = Player::create([
            'code' => 'P-001',
            'full_name' => 'محمد أحمد',
            'phone' => '01000000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $this->get('/admin/players')->assertOk()->assertSee($player->full_name);
        $this->get('/admin/players/create')->assertOk();
        $this->get("/admin/players/{$player->id}/edit")->assertOk()->assertSee($player->code);
    }
}
