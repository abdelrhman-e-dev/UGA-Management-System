<?php

namespace Tests\Feature\Filament;

use App\Enums\DirectorWidget;
use App\Enums\UserRole;
use App\Filament\Pages\DirectorSettings;
use App\Models\DirectorSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class DirectorSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_page_renders_and_defaults_to_all_widgets(): void
    {
        $this->get('/admin/director-settings')
            ->assertOk()
            ->assertSee('إعدادات بوابة المدير')
            ->assertSee('ملخص الشهر الحالي');

        Livewire::test(DirectorSettings::class)
            ->assertSet('data.visible_widgets', array_keys(DirectorWidget::options()));
    }

    public function test_it_hashes_the_password_and_saves_visible_widgets(): void
    {
        $widgets = [
            DirectorWidget::CurrentMonth->value,
            DirectorWidget::PayrollSummary->value,
        ];

        Livewire::test(DirectorSettings::class)
            ->set('data.access_password', 'secret123')
            ->set('data.access_password_confirmation', 'secret123')
            ->set('data.visible_widgets', $widgets)
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = DirectorSetting::firstOrFail();

        $this->assertTrue(Hash::check('secret123', $settings->access_password));
        $this->assertNotSame('secret123', $settings->access_password);
        $this->assertSame($widgets, $settings->visible_widgets);
    }

    public function test_blank_password_keeps_the_existing_hash(): void
    {
        $settings = DirectorSetting::current();
        $settings->update(['access_password' => Hash::make('oldpassword')]);

        $oldHash = $settings->access_password;

        Livewire::test(DirectorSettings::class)
            ->set('data.access_password', '')
            ->set('data.access_password_confirmation', '')
            ->set('data.visible_widgets', [DirectorWidget::CurrentMonth->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings->refresh();

        $this->assertSame($oldHash, $settings->access_password);
        $this->assertTrue(Hash::check('oldpassword', $settings->access_password));
    }

    public function test_it_requires_at_least_one_visible_widget(): void
    {
        Livewire::test(DirectorSettings::class)
            ->set('data.visible_widgets', [])
            ->call('save')
            ->assertHasFormErrors(['visible_widgets']);
    }

    public function test_it_rejects_mismatched_password_confirmation(): void
    {
        Livewire::test(DirectorSettings::class)
            ->set('data.access_password', 'secret123')
            ->set('data.access_password_confirmation', 'different')
            ->set('data.visible_widgets', [DirectorWidget::CurrentMonth->value])
            ->call('save')
            ->assertHasFormErrors(['access_password']);
    }
}
