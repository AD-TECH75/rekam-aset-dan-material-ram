<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_custom_design_with_a_real_server_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="loginForm"', false)
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('Selamat Datang!')
            ->assertSee('bi-envelope', false);
    }

    public function test_login_page_has_no_client_side_credentials(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('DEFAULT_PASSWORD', false)
            ->assertDontSee('DEFAULT_USERNAME', false)
            ->assertDontSee('window.location.href', false);
    }

    public function test_failed_login_shows_server_message_and_keeps_email(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email atau kata sandi salah.')
            ->assertSee('class="error-msg"', false)
            ->assertSee('value="'.$user->email.'"', false);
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
}
