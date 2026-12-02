<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_MESSAGE = PasswordResetLinkController::GENERIC_STATUS_MESSAGE;

    private const INVALID_TOKEN_MESSAGE = 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.';

    public function test_forgot_and_reset_password_pages_are_accessible_to_guests_and_redirect_authenticated_users(): void
    {
        $this->get(route('password.request'))->assertOk();
        $this->get(route('password.reset', ['token' => 'contoh-token', 'email' => 'user@example.test']))->assertOk();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('password.request'))
            ->assertRedirect(route('home'));

        $this->actingAs($user)
            ->get(route('password.reset', ['token' => 'contoh-token']))
            ->assertRedirect(route('home'));
    }

    public function test_login_page_links_to_forgot_password_and_all_three_pages_have_expected_titles(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>RAM - Login</title>', false)
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertSee('Lupa kata sandi?');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('<title>RAM - Lupa Kata Sandi</title>', false);

        $this->get(route('password.reset', ['token' => 'contoh-token']))
            ->assertOk()
            ->assertSee('<title>RAM - Reset Kata Sandi</title>', false);
    }

    public function test_registered_user_receives_reset_notification_with_generic_redirect_message(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post(route('password.email'), ['email' => $user->email]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('forgot_success', self::GENERIC_MESSAGE);

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_unregistered_email_returns_identical_response_without_sending_notification(): void
    {
        Notification::fake();

        $registered = User::factory()->create();

        $registeredResponse = $this->post(route('password.email'), ['email' => $registered->email]);
        $unregisteredResponse = $this->post(route('password.email'), ['email' => 'tidak-ada@example.test']);

        $this->assertSame($registeredResponse->getStatusCode(), $unregisteredResponse->getStatusCode());
        $this->assertSame(
            $registeredResponse->headers->get('Location'),
            $unregisteredResponse->headers->get('Location')
        );
        $this->assertSame(
            $registeredResponse->getSession()->get('forgot_success'),
            $unregisteredResponse->getSession()->get('forgot_success')
        );

        Notification::assertSentToTimes($registered, ResetPasswordNotification::class, 1);
        Notification::assertCount(1);
    }

    public function test_soft_deleted_user_does_not_receive_notification_and_gets_generic_message(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $user->delete();

        $response = $this->post(route('password.email'), ['email' => $user->email]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('forgot_success', self::GENERIC_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_broker_throttled_request_still_returns_generic_success_message(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        Password::createToken($user);

        $response = $this->post(route('password.email'), ['email' => $user->email]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('forgot_success', self::GENERIC_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_forgot_password_validates_empty_and_invalid_email_with_indonesian_messages(): void
    {
        $this->from(route('login'))
            ->post(route('password.email'), ['email' => ''])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.']);

        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('password.email'), ['email' => ''])
            ->assertOk()
            ->assertSee('class="wrapper active"', false)
            ->assertSee('Email wajib diisi.');

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'bukan-email'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Format email tidak valid.']);

        $this->from(route('password.request'))
            ->followingRedirects()
            ->post(route('password.email'), ['email' => 'bukan-email'])
            ->assertOk()
            ->assertSee('class="wrapper active"', false)
            ->assertSee('Format email tidak valid.');
    }

    public function test_forgot_password_endpoint_is_throttled_after_five_requests_per_minute(): void
    {
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.email'), ['email' => "user{$i}@example.test"])
                ->assertRedirect(route('password.request'));
        }

        $this->post(route('password.email'), ['email' => 'keenam@example.test'])
            ->assertTooManyRequests();
    }

    public function test_reset_password_notification_email_content_is_indonesian_and_uses_reset_route(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Teknisi',
            'email' => 'budi@example.test',
        ]);

        $notification = new ResetPasswordNotification('token-uji-123');
        $mail = $notification->toMail($user);

        $this->assertSame('Atur Ulang Kata Sandi - RAM', $mail->subject);
        $this->assertStringContainsString('Budi Teknisi', (string) $mail->greeting);
        $this->assertSame('Atur Ulang Kata Sandi', $mail->actionText);

        $expectedUrl = url(route('password.reset', [
            'token' => 'token-uji-123',
            'email' => 'budi@example.test',
        ], false));

        $this->assertSame($expectedUrl, $mail->actionUrl);
        $this->assertStringStartsWith('http', $mail->actionUrl);
        $this->assertStringContainsString('token-uji-123', $mail->actionUrl);
        $this->assertStringContainsString(urlencode('budi@example.test'), $mail->actionUrl);

        $bodyText = implode("\n", array_merge($mail->introLines, $mail->outroLines));
        $this->assertStringContainsString('60 menit', $bodyText);
        $this->assertStringContainsString('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini.', $bodyText);
        $this->assertEmpty($mail->attachments);
    }

    public function test_reset_password_page_displays_token_and_email_from_url(): void
    {
        $this->get(route('password.reset', ['token' => 'token-dari-url', 'email' => 'budi@example.test']))
            ->assertOk()
            ->assertSee('css/auth.css?v=', false)
            ->assertSee('<h2>Atur Ulang Kata Sandi</h2>', false)
            ->assertSee('name="token"', false)
            ->assertSee('value="token-dari-url"', false)
            ->assertSee('name="email"', false)
            ->assertSee('value="budi@example.test"', false);
    }

    public function test_user_can_reset_password_with_valid_token_and_must_login_manually_afterwards(): void
    {
        Event::fake([PasswordReset::class]);

        $user = User::factory()->create([
            'password' => Hash::make('kata-sandi-lama'),
            'remember_token' => 'token-ingat-lama',
        ]);

        $token = Password::createToken($user);

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);

        $response = $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.');

        $this->assertGuest();

        $loginHtml = $this->get(route('login'))->assertOk()->getContent();
        $this->assertStringContainsString('Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.', $loginHtml);
        $this->assertLessThan(
            strpos($loginHtml, 'id="forgotForm"'),
            strpos($loginHtml, 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.')
        );

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('kata-sandi-baru', $freshUser->password));
        $this->assertNotSame('token-ingat-lama', $freshUser->remember_token);
        $this->assertSame(60, strlen($freshUser->remember_token));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        Event::assertDispatched(PasswordReset::class, fn (PasswordReset $event) => $event->user->is($user));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'kata-sandi-baru',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($freshUser);
    }

    public function test_invalid_token_is_rejected_with_indonesian_message_and_password_remains_unchanged(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('kata-sandi-lama'),
        ]);

        Password::createToken($user);

        $response = $this->from(route('password.reset', ['token' => 'token-salah', 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => 'token-salah',
                'email' => $user->email,
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'kata-sandi-baru',
            ]);

        $response->assertRedirect(route('password.reset', ['token' => 'token-salah', 'email' => $user->email]))
            ->assertSessionHasErrors(['email' => self::INVALID_TOKEN_MESSAGE]);

        $this->assertTrue(Hash::check('kata-sandi-lama', $user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('kata-sandi-lama'),
        ]);

        $token = Password::createToken($user);

        $this->travel(61)->minutes();

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasErrors(['email' => self::INVALID_TOKEN_MESSAGE]);

        $this->assertTrue(Hash::check('kata-sandi-lama', $user->fresh()->password));
    }

    public function test_reset_password_validates_password_length_confirmation_and_matching_email(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('kata-sandi-lama'),
        ]);
        $otherUser = User::factory()->create();

        $token = Password::createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors(['password' => 'Kata sandi baru minimal 8 karakter.']);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'tidak-cocok',
            ])
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi tidak cocok.']);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $otherUser->email,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasErrors(['email' => self::INVALID_TOKEN_MESSAGE]);

        $this->assertTrue(Hash::check('kata-sandi-lama', $user->fresh()->password));
    }

    public function test_reset_token_cannot_be_used_twice(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('kata-sandi-lama'),
        ]);

        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru-1',
            'password_confirmation' => 'kata-sandi-baru-1',
        ])->assertRedirect(route('login'));

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru-2',
            'password_confirmation' => 'kata-sandi-baru-2',
        ])->assertSessionHasErrors(['email' => self::INVALID_TOKEN_MESSAGE]);

        $this->assertTrue(Hash::check('kata-sandi-baru-1', $user->fresh()->password));
    }

    public function test_token_for_user_soft_deleted_after_token_creation_is_rejected_and_user_stays_inactive(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('kata-sandi-lama'),
        ]);

        $token = Password::createToken($user);
        $user->delete();

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasErrors(['email' => self::INVALID_TOKEN_MESSAGE]);

        $freshUser = User::withTrashed()->findOrFail($user->id);
        $this->assertTrue($freshUser->trashed());
        $this->assertTrue(Hash::check('kata-sandi-lama', $freshUser->password));
    }

    public function test_mail_delivery_failure_still_returns_generic_redirect_without_server_error(): void
    {
        Password::shouldReceive('sendResetLink')
            ->once()
            ->andThrow(new RuntimeException('SMTP Google menolak permintaan'));

        $response = $this->post(route('password.email'), [
            'email' => 'pengguna@example.test',
        ]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('forgot_success', self::GENERIC_MESSAGE);
    }

    public function test_password_reset_and_google_smtp_configuration_and_env_example_are_safe(): void
    {
        $this->assertSame(60, config('auth.passwords.users.expire'));
        $this->assertSame('smtp', config('mail.mailers.smtp.transport'));
        $this->assertNotNull(config('mail.mailers.smtp.host'));

        $example = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('MAIL_MAILER=smtp', $example);
        $this->assertStringContainsString('MAIL_HOST=smtp.gmail.com', $example);
        $this->assertStringContainsString('MAIL_PORT=587', $example);
        $this->assertStringContainsString('MAIL_ENCRYPTION=tls', $example);
        $this->assertMatchesRegularExpression('/^MAIL_USERNAME=\s*$/m', $example);
        $this->assertMatchesRegularExpression('/^MAIL_PASSWORD=\s*$/m', $example);
        $this->assertDoesNotMatchRegularExpression('/re_[A-Za-z0-9]{10,}/', $example);
    }
}
