<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private const AVATAR = 'https://img.example.test/me.png';

    private function profilePayload(array $override = []): array
    {
        return array_merge(['name' => 'Nama Baru', 'avatar_url' => self::AVATAR], $override);
    }

    private function withAvatar(User $user, string $url = self::AVATAR): User
    {
        $user->forceFill(['avatar_url' => $url])->save();

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('settings.index'))->assertRedirect(route('login'));
        $this->put(route('settings.profile.update'), $this->profilePayload())->assertRedirect(route('login'));
        $this->put(route('settings.email.update'), [])->assertRedirect(route('login'));
        $this->put(route('settings.password.update'), [])->assertRedirect(route('login'));
        $this->delete(route('settings.avatar.reset'))->assertRedirect(route('login'));
    }

    public function test_all_roles_can_open_settings_page(): void
    {
        foreach (['admin', 'technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create(['name' => 'Pengguna '.$role]))
                ->get(route('settings.index'))
                ->assertOk()
                ->assertSee('Pengguna '.$role)
                ->assertSee('name="avatar_url"', false)
                ->assertSee(route('settings.email.update'))
                ->assertSee(route('settings.password.update'))
                ->assertSee('<span class="page-location fw-semibold">Pengaturan</span>', false);
        }
    }

    public function test_user_can_update_name_and_avatar_link_but_not_role(): void
    {
        $user = User::factory()->viewer()->create();

        $this->actingAs($user)
            ->put(route('settings.profile.update'), $this->profilePayload(['role' => 'admin']))
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame(self::AVATAR, $user->avatar_url);
        $this->assertSame(self::AVATAR, $user->avatarUrl());
        $this->assertSame(UserRole::Viewer, $user->role);
    }

    public function test_invalid_name_and_avatar_links_are_rejected(): void
    {
        $user = User::factory()->viewer()->create(['name' => 'Nama Lama']);
        $this->actingAs($user);

        $invalidLinks = [
            'http://img.example.test/me.png',
            'javascript:alert(1)',
            'bukan url',
            'https://user:pass@img.example.test/me.png',
            'https://img.example.test/'.str_repeat('a', 500),
        ];

        foreach ($invalidLinks as $url) {
            $this->put(route('settings.profile.update'), $this->profilePayload(['avatar_url' => $url]))
                ->assertSessionHasErrors('avatar_url', null, 'profile');
        }

        $this->put(route('settings.profile.update'), $this->profilePayload(['name' => '']))
            ->assertSessionHasErrors('name', null, 'profile');

        $user->refresh();

        $this->assertNull($user->avatar_url);
        $this->assertSame('Nama Lama', $user->name);
    }

    public function test_empty_avatar_link_restores_default(): void
    {
        $user = $this->withAvatar(User::factory()->viewer()->create());

        $this->actingAs($user)
            ->put(route('settings.profile.update'), $this->profilePayload(['avatar_url' => '']))
            ->assertRedirect(route('settings.index'));

        $user->refresh();

        $this->assertNull($user->avatar_url);
        $this->assertStringStartsWith('https://ui-avatars.com/api/?', $user->avatarUrl());
    }

    public function test_user_can_reset_own_avatar(): void
    {
        $user = $this->withAvatar(User::factory()->technician()->create());

        $this->actingAs($user)
            ->delete(route('settings.avatar.reset'))
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('success');

        $this->assertNull($user->fresh()->avatar_url);
    }

    public function test_navbar_shows_own_custom_avatar(): void
    {
        $user = $this->withAvatar(User::factory()->viewer()->create());

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('src="'.self::AVATAR.'"', false)
            ->assertSee('onerror="this.remove()"', false);
    }

    public function test_settings_page_shows_reset_button_only_when_custom_avatar_is_set(): void
    {
        $custom = $this->withAvatar(User::factory()->viewer()->create());
        $plain = User::factory()->viewer()->create();

        $this->actingAs($custom)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee(route('settings.avatar.reset'))
            ->assertSee('Kembalikan ke foto bawaan');

        $this->actingAs($plain)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee(route('settings.avatar.reset'))
            ->assertDontSee('Kembalikan ke foto bawaan');
    }

    public function test_email_update_requires_current_password_and_unique_email(): void
    {
        $user = User::factory()->technician()->create([
            'email' => 'lama@example.test',
            'password' => Hash::make('rahasia123'),
        ]);
        User::factory()->create(['email' => 'dipakai@example.test']);
        User::factory()->create(['email' => 'nonaktif@example.test'])->delete();

        $this->actingAs($user);

        $cases = [
            [['email' => 'baru@example.test', 'current_password' => 'salah'], 'current_password'],
            [['email' => 'baru@example.test', 'current_password' => ''], 'current_password'],
            [['email' => 'bukan-email', 'current_password' => 'rahasia123'], 'email'],
            [['email' => 'dipakai@example.test', 'current_password' => 'rahasia123'], 'email'],
            [['email' => 'nonaktif@example.test', 'current_password' => 'rahasia123'], 'email'],
        ];

        foreach ($cases as [$payload, $field]) {
            $this->put(route('settings.email.update'), $payload)
                ->assertSessionHasErrors($field, null, 'email');
        }

        $this->assertSame('lama@example.test', $user->fresh()->email);

        $this->put(route('settings.email.update'), [
            'email' => 'baru@example.test',
            'current_password' => 'rahasia123',
        ])->assertRedirect(route('settings.index'))->assertSessionHas('success');

        $this->assertSame('baru@example.test', $user->fresh()->email);

        // Email milik sendiri boleh dikirim ulang
        $this->put(route('settings.email.update'), [
            'email' => 'baru@example.test',
            'current_password' => 'rahasia123',
        ])->assertSessionHas('success');
    }

    public function test_password_update_validates_and_changes_password(): void
    {
        $user = User::factory()->viewer()->create(['password' => Hash::make('rahasia123')]);
        $this->actingAs($user);

        $cases = [
            [
                ['current_password' => 'salah', 'password' => 'barubaru123', 'password_confirmation' => 'barubaru123'],
                'current_password',
            ],
            [
                ['current_password' => '', 'password' => 'barubaru123', 'password_confirmation' => 'barubaru123'],
                'current_password',
            ],
            [
                ['current_password' => 'rahasia123', 'password' => 'pendek', 'password_confirmation' => 'pendek'],
                'password',
            ],
            [
                ['current_password' => 'rahasia123', 'password' => 'barubaru123', 'password_confirmation' => 'beda12345'],
                'password',
            ],
            [
                ['current_password' => 'rahasia123', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'],
                'password',
            ],
        ];

        foreach ($cases as [$payload, $field]) {
            $this->put(route('settings.password.update'), $payload)
                ->assertSessionHasErrors($field, null, 'password');
        }

        $this->assertTrue(Hash::check('rahasia123', $user->fresh()->password));

        $this->put(route('settings.password.update'), [
            'current_password' => 'rahasia123',
            'password' => 'barubaru123',
            'password_confirmation' => 'barubaru123',
        ])->assertRedirect(route('settings.index'))->assertSessionHas('success');

        $user->refresh();

        $this->assertTrue(Hash::check('barubaru123', $user->password));
        $this->assertFalse(Hash::check('rahasia123', $user->password));
    }

    public function test_admin_can_reset_other_users_avatar_and_sees_badge_without_loading_it(): void
    {
        $admin = User::factory()->admin()->create();
        $user = $this->withAvatar(User::factory()->viewer()->create(), 'https://img.example.test/other.png');
        $plain = User::factory()->viewer()->create();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Foto custom')
            ->assertSee(route('users.avatar.reset', $user))
            ->assertDontSee(route('users.avatar.reset', $plain))
            ->assertDontSee('https://img.example.test/other.png');

        $this->patch(route('users.avatar.reset', $user))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertNull($user->fresh()->avatar_url);
    }

    public function test_non_admin_cannot_reset_other_users_avatar(): void
    {
        $user = $this->withAvatar(User::factory()->viewer()->create());

        foreach (['technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->patch(route('users.avatar.reset', $user))
                ->assertForbidden();
        }

        $this->assertSame(self::AVATAR, $user->fresh()->avatar_url);
    }

    public function test_admin_cannot_set_avatar_of_other_users(): void
    {
        $user = User::factory()->viewer()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $user), [
                'name' => 'Nama Diubah Admin',
                'email' => $user->email,
                'role' => 'viewer',
                'avatar_url' => 'https://evil.example.test/x.png',
            ])
            ->assertRedirect(route('users.index'));

        $user->refresh();

        $this->assertSame('Nama Diubah Admin', $user->name);
        $this->assertNull($user->avatar_url);
    }

    public function test_settings_link_is_in_sidebar_and_account_menu(): void
    {
        foreach (['admin', 'technician', 'viewer'] as $role) {
            $html = $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('home'))
                ->assertOk()
                ->getContent();

            $this->assertGreaterThanOrEqual(
                2,
                substr_count($html, 'href="'.route('settings.index').'"')
            );
        }
    }
}
