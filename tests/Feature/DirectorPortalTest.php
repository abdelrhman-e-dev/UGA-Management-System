<?php

namespace Tests\Feature;

use App\Models\DirectorSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DirectorPortalTest extends TestCase
{
    use RefreshDatabase;

    private function configurePassword(string $password = 'director123'): void
    {
        DirectorSetting::current()->update([
            'access_password' => Hash::make($password),
        ]);
    }

    public function test_guests_are_redirected_to_the_director_login(): void
    {
        $this->get('/director-report')
            ->assertRedirect('/director-report/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/director-report/login')
            ->assertOk()
            ->assertSee('بوابة المدير')
            ->assertSee('<title>دخول بوابة المدير | UGA Management System</title>', false)
            ->assertSee('name="description"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('images/logo.svg', false)
            ->assertSee('images/LOGO.png', false)
            ->assertSee('UGA')
            ->assertSee('data-theme-option="light"', false)
            ->assertSee('localStorage.getItem(\'theme\')', false);
    }

    public function test_admin_authentication_does_not_grant_director_access(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/director-report')
            ->assertRedirect('/director-report/login');
    }

    public function test_correct_password_authenticates_the_director_session(): void
    {
        $this->configurePassword();

        $response = $this->post('/director-report/login', [
            'password' => 'director123',
        ]);

        $response->assertRedirect('/director-report');
        $response->assertCookie('uga_director_session');

        $this->get('/director-report')
            ->assertOk()
            ->assertSee('لوحة المدير');

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->configurePassword();

        $this->from('/director-report/login')
            ->post('/director-report/login', ['password' => 'wrong'])
            ->assertRedirect('/director-report/login')
            ->assertSessionHasErrors('password');

        $this->get('/director-report')
            ->assertRedirect('/director-report/login');
    }

    public function test_login_is_rejected_when_no_password_is_configured(): void
    {
        DirectorSetting::current()->update(['access_password' => null]);

        $this->from('/director-report/login')
            ->post('/director-report/login', ['password' => 'anything'])
            ->assertRedirect('/director-report/login')
            ->assertSessionHasErrors('password');
    }

    public function test_logout_clears_the_director_session(): void
    {
        $this->configurePassword();

        $this->post('/director-report/login', ['password' => 'director123'])
            ->assertRedirect('/director-report');

        $this->post('/director-report/logout')
            ->assertRedirect('/director-report/login');

        $this->get('/director-report')
            ->assertRedirect('/director-report/login');
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $this->configurePassword();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/director-report/login', ['password' => 'wrong'])
                ->assertStatus(302);
        }

        $this->post('/director-report/login', ['password' => 'wrong'])
            ->assertStatus(429);
    }
}
