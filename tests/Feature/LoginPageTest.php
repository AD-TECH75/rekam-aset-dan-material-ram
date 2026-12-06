<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_custom_design_with_both_panels_and_real_server_forms(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>RAM - Login</title>', false)
            ->assertSee('class="wrapper"', false)
            ->assertDontSee('class="wrapper active"', false)
            ->assertSee('data-login-url="'.route('login').'"', false)
            ->assertSee('data-forgot-url="'.route('password.request').'"', false)
            ->assertSee('id="loginForm"', false)
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('id="forgotForm"', false)
            ->assertSee('action="'.route('password.email').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('Selamat Datang!')
            ->assertSee('bi-envelope', false)
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertSee('Lupa kata sandi?')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Kembali ke login');
    }

    public function test_forgot_password_route_renders_same_view_with_active_forgot_panel(): void
    {
        $html = $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('<title>RAM - Lupa Kata Sandi</title>', false)
            ->assertSee('class="wrapper active"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="form-box login"[^>]*\binert\b/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div class="form-box forgot"[^>]*\binert\b/', $html);
    }

    public function test_auth_css_contains_expected_panel_and_animation_selectors_without_register(): void
    {
        $css = file_get_contents(public_path('css/auth.css'));

        $this->assertStringContainsString('.wrapper .form-box.forgot', $css);
        $this->assertStringContainsString('right: 0;', $css);
        $this->assertStringContainsString('.wrapper.active .form-box.forgot .animation', $css);
        $this->assertStringContainsString('.wrapper .info-text.forgot', $css);
        $this->assertStringContainsString('left: 0;', $css);
        $this->assertStringContainsString('.wrapper.active .info-text.forgot .animation', $css);
        $this->assertStringContainsString('.wrapper.active .bg-animate2', $css);
        $this->assertStringContainsString('rotate(-11deg) skewY(-41deg)', $css);
        $this->assertStringNotContainsString('.register', $css);
    }

    public function test_register_markup_and_route_do_not_exist(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Sign-Up', false)
            ->assertDontSee('Sign Up', false)
            ->assertDontSee('Join Us', false);
    }

    public function test_login_page_has_no_client_side_credentials_and_loads_versioned_static_assets(): void
    {
        $cssPath = public_path('css/auth.css');
        $jsPath = public_path('js/auth.js');

        $this->assertFileExists($cssPath);
        $this->assertFileExists($jsPath);
        $this->assertDirectoryDoesNotExist(public_path('loginpagetest'));

        $cssContent = file_get_contents($cssPath);
        $jsContent = file_get_contents($jsPath);

        $this->assertStringContainsString('prefers-reduced-motion', $cssContent);
        $this->assertStringContainsString('@media (max-width', $cssContent);
        $this->assertStringContainsString('history.replaceState', $jsContent);

        foreach (['DEFAULT_USERNAME', 'DEFAULT_PASSWORD', 'window.location.href', 'alert(', 'index.html', 'register'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $jsContent);
        }

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('css/auth.css?v=', false)
            ->assertSee('js/auth.js?v=', false)
            ->assertDontSee('DEFAULT_PASSWORD', false)
            ->assertDontSee('DEFAULT_USERNAME', false)
            ->assertDontSee('window.location.href', false);
    }

    public function test_failed_login_shows_server_message_and_keeps_email_only_in_login_form(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="wrapper"', false)
            ->assertSee('Email atau kata sandi salah.')
            ->assertSee('class="error-msg"', false)
            ->assertSee('id="login-email" name="email" value="'.$user->email.'"', false)
            ->assertSee('id="forgot-email" name="email" value=""', false);
    }

    public function test_validation_message_is_shown_when_fields_are_empty(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), ['email' => '', 'password' => ''])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email wajib diisi.');
    }

    public function test_rate_limited_login_renders_disabled_login_page_with_countdown(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => 'user@example.com',
                'password' => 'salah',
            ]);
        }

        $response = $this->post(route('login.store'), [
            'email' => 'user@example.com',
            'password' => 'salah',
        ]);

        $response->assertStatus(429)
            ->assertSee('<title>RAM - Login</title>', false)
            ->assertSee('id="loginForm"', false)
            ->assertSee('data-rate-limit-box', false)
            ->assertSee('data-rate-limit-seconds', false)
            ->assertSee('Silakan tunggu 1 menit');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*id="login-email"[^>]*\bdisabled\b/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="login-password"[^>]*\bdisabled\b/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*type="submit"[^>]*\bdisabled\b/', $html);
    }
}
