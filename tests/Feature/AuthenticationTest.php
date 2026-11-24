<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function registerRoleRoutes(): void
    {
        Route::middleware(['web', 'auth', 'role:admin'])
            ->get('/_test/admin-only', fn () => 'ok');

        Route::middleware(['web', 'auth', 'role:admin,teknisi'])
            ->get('/_test/staff-only', fn () => 'ok');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_page_is_shown_to_guest(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk');
    }

    public function test_authenticated_user_cannot_open_login_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('home'));
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_soft_deleted_user_cannot_login(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);
        $user->delete();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_new_user_defaults_to_viewer_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame(UserRole::Viewer, $user->fresh()->role);
    }

    public function test_admin_only_route_allows_admin_only(): void
    {
        $this->registerRoleRoutes();

        $this->actingAs(User::factory()->admin()->create())->get('/_test/admin-only')->assertOk();
        $this->actingAs(User::factory()->technician()->create())->get('/_test/admin-only')->assertForbidden();
        $this->actingAs(User::factory()->viewer()->create())->get('/_test/admin-only')->assertForbidden();
    }

    public function test_staff_route_allows_admin_and_technician_but_not_viewer(): void
    {
        $this->registerRoleRoutes();

        $this->actingAs(User::factory()->admin()->create())->get('/_test/staff-only')->assertOk();
        $this->actingAs(User::factory()->technician()->create())->get('/_test/staff-only')->assertOk();
        $this->actingAs(User::factory()->viewer()->create())->get('/_test/staff-only')->assertForbidden();
    }

    public function test_role_route_redirects_guest_to_login(): void
    {
        $this->registerRoleRoutes();

        $this->get('/_test/admin-only')->assertRedirect(route('login'));
    }

    public function test_admin_seeder_creates_one_active_admin(): void
    {
        config(['ram.admin' => [
            'name' => 'Admin RAM',
            'email' => 'admin@example.test',
            'password' => 'password-rahasia',
        ]]);

        $this->app->make(AdminUserSeeder::class)->run();
        $this->app->make(AdminUserSeeder::class)->run();

        $this->assertSame(1, User::withTrashed()->where('email', 'admin@example.test')->count());

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('password-rahasia', $admin->password));
    }

    public function test_admin_seeder_requires_credentials(): void
    {
        config(['ram.admin' => ['name' => 'Admin', 'email' => null, 'password' => null]]);

        $this->expectException(RuntimeException::class);

        $this->app->make(AdminUserSeeder::class)->run();
    }
}
