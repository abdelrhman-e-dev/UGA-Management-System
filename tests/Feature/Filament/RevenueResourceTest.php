<?php

namespace Tests\Feature\Filament;

use App\Enums\PaymentMethod;
use App\Enums\PlayerStatus;
use App\Enums\RevenueType;
use App\Enums\UserRole;
use App\Filament\Resources\RevenueResource\Pages\CreateRevenue;
use App\Models\Player;
use App\Models\Revenue;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RevenueResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_revenue_pages_render(): void
    {
        $team = Team::create(['name' => 'فريق الناشئين', 'is_active' => true]);

        $group = TrainingGroup::create([
            'team_id' => $team->id,
            'name' => 'مجموعة أ',
            'default_fee' => 500,
        ]);

        $player = Player::create([
            'full_name' => 'محمد أحمد',
            'guardian_phone' => '01100000000',
            'training_group_id' => $group->id,
            'status' => PlayerStatus::Active,
        ]);

        $revenue = Revenue::create([
            'type' => RevenueType::Private,
            'player_id' => $player->id,
            'amount' => 300,
            'revenue_date' => now()->toDateString(),
            'notes' => 'حصة فردية',
        ]);

        $revenue->refresh();

        $this->assertSame(PaymentMethod::Cash, $revenue->payment_method);

        $this->get('/admin/revenues')
            ->assertOk()
            ->assertSee('حصص فردية (برايفيت)')
            ->assertSee('حصة فردية');
        $this->get('/admin/revenues/create')
            ->assertOk()
            ->assertSee('النوع');
        $this->get("/admin/revenues/{$revenue->id}/edit")
            ->assertOk()
            ->assertSee('ملاحظات');
    }

    public function test_revenue_can_be_created_with_instapay(): void
    {
        Livewire::test(CreateRevenue::class)
            ->fillForm([
                'type' => RevenueType::Cafeteria->value,
                'amount' => 250,
                'payment_method' => PaymentMethod::InstaPay->value,
                'revenue_date' => '2026-12-05',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $revenue = Revenue::query()->sole();

        $this->assertSame(RevenueType::Cafeteria, $revenue->type);
        $this->assertSame(PaymentMethod::InstaPay, $revenue->payment_method);
        $this->assertSame('250.00', $revenue->amount);
    }
}
