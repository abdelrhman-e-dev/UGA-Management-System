<?php

namespace Tests\Feature\Filament;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamAndGroupResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_teams_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $this->get('/admin/teams')->assertOk()->assertSee($team->name);
        $this->get('/admin/teams/create')->assertOk();
    }

    public function test_training_groups_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
            'days' => ['sat', 'mon', 'wed'],
            'start_time' => '16:00',
            'end_time' => '18:00',
        ]);

        $this->get('/admin/training-groups')->assertOk()->assertSee('السبت');
        $this->get('/admin/training-groups/create')->assertOk();
    }
}
