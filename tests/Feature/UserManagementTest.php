<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Budi Teknisi',
            'email' => 'budi@example.test',
            'role' => 'teknisi',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $target = User::factory()->viewer()->create();

        foreach (['technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());

            $this->get(route('users.index'))->assertForbidden();
            $this->get(route('users.create'))->assertForbidden();
            $this->post(route('users.store'), $this->payload())->assertForbidden();
            $this->get(route('users.edit', $target))->assertForbidden();
            $this->put(route('users.update', $target), $this->payload(['email' => 'baru@example.test']))->assertForbidden();
            $this->delete(route('users.destroy', $target))->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'budi@example.test']);
        $this->assertNotSoftDeleted($target);
    }

    public function test_admin_sees_active_users_only(): void
    {
        User::factory()->technician()->create(['name' => 'Aktif Teknisi']);
        User::factory()->viewer()->create(['name' => 'Nonaktif Viewer'])->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Aktif Teknisi')
            ->assertDontSee('Nonaktif Viewer');
    }

    public function test_admin_can_create_user(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), $this->payload())
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'budi@example.test')->firstOrFail();

        $this->assertSame('Budi Teknisi', $user->name);
        $this->assertSame(UserRole::Technician, $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_invalid_input_is_rejected_on_create(): void
    {
        User::factory()->create(['email' => 'dipakai@example.test']);
        $this->actingAs(User::factory()->admin()->create());

        $cases = [
            ['name', ['name' => '']],
            ['email', ['email' => '']],
            ['email', ['email' => 'bukan-email']],
            ['email', ['email' => 'dipakai@example.test']],
            ['role', ['role' => '']],
            ['role', ['role' => 'superadmin']],
            ['password', ['password' => '', 'password_confirmation' => '']],
            ['password', ['password' => 'pendek', 'password_confirmation' => 'pendek']],
            ['password', ['password_confirmation' => 'beda12345']],
        ];

        foreach ($cases as [$field, $override]) {
            $this->post(route('users.store'), $this->payload($override))
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('users', 2);
    }

    public function test_email_of_deactivated_user_cannot_be_reused(): void
    {
        User::factory()->create(['email' => 'lama@example.test'])->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), $this->payload(['email' => 'lama@example.test']))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $user = User::factory()->viewer()->create(['password' => Hash::make('lama12345')]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $user), [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'role' => 'teknisi',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame(UserRole::Technician, $user->role);
        $this->assertTrue(Hash::check('lama12345', $user->password));
    }

    public function test_admin_can_change_user_password(): void
    {
        $user = User::factory()->viewer()->create(['password' => Hash::make('lama12345')]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'viewer',
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_update_rejects_email_of_another_user(): void
    {
        User::factory()->create(['email' => 'lain@example.test']);
        $user = User::factory()->viewer()->create(['email' => 'asli@example.test']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => 'lain@example.test',
                'role' => 'viewer',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'asli@example.test']);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('users.update', $admin), [
                'name' => 'Admin Baru',
                'email' => $admin->email,
                'role' => 'viewer',
            ])
            ->assertRedirect(route('users.index'));

        $admin->refresh();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame('Admin Baru', $admin->name);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($admin);
    }

    public function test_admin_can_deactivate_other_user(): void
    {
        $user = User::factory()->viewer()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($user);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_deactivated_user_cannot_be_edited(): void
    {
        $user = User::factory()->viewer()->create();
        $user->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('users.edit', $user))
            ->assertNotFound();
    }

    public function test_admin_menu_is_visible_for_admin(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('home'))
            ->assertSee(route('users.index'))
            ->assertSee(route('trash.index'));
    }

    public function test_admin_menu_is_hidden_for_non_admin(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('trash.index'));
    }
}
