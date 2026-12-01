<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_has_notifications_theme_toggle_and_account_but_no_fullscreen(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="notif-menu"', false)
            ->assertSee('id="theme-toggle"', false)
            ->assertSee('id="account-menu"', false)
            ->assertDontSee('data-lte-toggle="fullscreen"', false)
            ->assertDontSee('user-menu', false)
            ->assertDontSee('navbar-text', false);
    }

    public function test_navbar_widgets_are_ordered_notifications_theme_account(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertSeeInOrder(['id="notif-menu"', 'id="theme-toggle"', 'id="account-menu"'], false);
    }

    public function test_account_dropdown_shows_name_role_email_and_logout(): void
    {
        $user = User::factory()->technician()->create([
            'name' => 'Budi Teknisi',
            'email' => 'budi@example.test',
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Budi Teknisi')
            ->assertSee('budi@example.test')
            ->assertSee('mt-1">Teknisi</span>', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Keluar');
    }

    public function test_default_avatar_is_initial_with_stable_color_from_external_service(): void
    {
        $user = User::factory()->make(['name' => 'administrator', 'email' => 'admin@example.test']);

        $url = $user->defaultAvatarUrl();

        $this->assertStringStartsWith('https://ui-avatars.com/api/?', $url);
        $this->assertStringContainsString('name=A&', $url);
        $this->assertStringContainsString('length=1', $url);
        $this->assertSame('A', $user->avatarInitial());
        $this->assertSame($url, $user->defaultAvatarUrl());
        $this->assertContains($user->avatarColor(), User::AVATAR_COLORS);
    }

    public function test_avatar_initial_handles_multibyte_and_blank_names(): void
    {
        $this->assertSame('É', User::factory()->make(['name' => 'élodie'])->avatarInitial());
        $this->assertSame('?', User::factory()->make(['name' => '   '])->avatarInitial());
    }

    public function test_custom_avatar_url_takes_priority_over_default(): void
    {
        $user = User::factory()->make(['avatar_url' => 'https://img.example.test/me.png']);

        $this->assertSame('https://img.example.test/me.png', $user->avatarUrl());
    }

    public function test_navbar_renders_avatar_from_external_url_with_fallback(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertSee('avatar-circle', false)
            ->assertSee('https://ui-avatars.com/api/?', false)
            ->assertSee('referrerpolicy="no-referrer"', false)
            ->assertSee('onerror="this.remove()"', false);
    }

    public function test_page_title_uses_ram_prefix_and_location_is_shown_in_navbar(): void
    {
        $response = $this->actingAs(User::factory()->viewer()->create())
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('<span class="page-location fw-semibold">Data Barang</span>', false)
            ->assertDontSee('app-content-header', false);

        $this->assertMatchesRegularExpression(
            '/<title>\s*RAM -\s+Data Barang\s*<\/title>/',
            $response->getContent()
        );
    }

    public function test_login_page_title_is_ram_login(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('<title>RAM - Login</title>', false);
    }

    public function test_notifications_list_latest_stock_activity_for_all_roles(): void
    {
        $barang = Barang::factory()->create(['nama_barang' => 'Tinta Printer', 'satuan' => 'botol']);
        $masuk = MutasiStok::factory()->masuk()->create(['id_barang' => $barang->id, 'jumlah' => 12]);
        $keluar = MutasiStok::factory()->keluar()->create(['id_barang' => $barang->id, 'jumlah' => 2]);
        $dihapus = MutasiStok::factory()->masuk()->create(['id_barang' => $barang->id]);
        $dihapus->delete();

        foreach (['admin', 'technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('chart.index'))
                ->assertOk()
                ->assertSee('data-notif-id="'.$masuk->id.'"', false)
                ->assertSee('data-notif-id="'.$keluar->id.'"', false)
                ->assertDontSee('data-notif-id="'.$dihapus->id.'"', false)
                ->assertSee('Barang masuk: 12 botol Tinta Printer')
                ->assertSee('Barang keluar: 2 botol Tinta Printer');
        }
    }

    public function test_low_stock_notification_is_for_technician_only(): void
    {
        Barang::factory()->create(['nama_barang' => 'Spidol Papan', 'satuan' => 'pcs', 'stok_minimum' => 10]);

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('chart.index'))
            ->assertOk()
            ->assertSee('Stok menipis')
            ->assertSee('data-notif-low', false)
            ->assertSee('Sisa 0 pcs (minimum 10)')
            ->assertSee('data-low-count="1"', false);

        foreach (['admin', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('chart.index'))
                ->assertOk()
                ->assertDontSee('Stok menipis')
                ->assertDontSee('data-notif-low', false)
                ->assertSee('data-low-count="0"', false);
        }
    }

    public function test_account_menu_follows_config_order_and_hides_missing_or_unauthorized_items(): void
    {
        config(['navigation.account_menu' => [
            ['label' => 'Menu Hantu', 'icon' => 'bi-x', 'route' => 'rute.tidak.ada'],
            ['label' => 'Menu Pertama', 'icon' => 'bi-1-circle', 'route' => 'rekap.index'],
            ['label' => 'Menu Admin', 'icon' => 'bi-shield', 'route' => 'users.index', 'can' => 'admin'],
            ['label' => 'Menu Kedua', 'icon' => 'bi-2-circle', 'route' => 'barang.index'],
        ]]);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertSeeInOrder(['Menu Pertama', 'Menu Kedua'])
            ->assertDontSee('Menu Hantu')
            ->assertDontSee('Menu Admin');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('home'))
            ->assertSeeInOrder(['Menu Pertama', 'Menu Admin', 'Menu Kedua']);
    }

    public function test_navbar_left_displays_page_name_only_without_ram_prefix(): void
    {
        $admin = User::factory()->admin()->create();

        $pages = [
            'home' => 'Dashboard',
            'barang.index' => 'Data Barang',
            'mutasi.index' => 'Transaksi Stok',
            'rekap.index' => 'Rekapitulasi Stok',
            'chart.index' => 'Grafik Pergerakan Stok',
            'settings.index' => 'Pengaturan',
        ];

        foreach ($pages as $routeName => $title) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('<span class="page-location fw-semibold">'.$title.'</span>', false)
                ->assertDontSee('RAM /', false);
        }
    }

    public function test_logout_form_exists_only_inside_account_dropdown_for_all_roles_and_pages(): void
    {
        $logoutAction = 'action="'.route('logout').'"';

        $assertSingleLogoutInsideAccountMenu = function (string $html) use ($logoutAction): void {
            $this->assertSame(1, substr_count($html, $logoutAction));

            $accountPos = strpos($html, 'id="account-menu"');
            $logoutPos = strpos($html, $logoutAction);

            $this->assertNotFalse($accountPos);
            $this->assertNotFalse($logoutPos);
            $this->assertGreaterThan($accountPos, $logoutPos);
        };

        foreach (['admin', 'technician', 'viewer'] as $role) {
            $user = User::factory()->{$role}()->create();

            $homeResponse = $this->actingAs($user)
                ->get(route('home'))
                ->assertOk()
                ->assertDontSee('user-menu', false)
                ->assertDontSee('data-lte-toggle="fullscreen"', false);

            $assertSingleLogoutInsideAccountMenu($homeResponse->getContent());

            $settingsResponse = $this->actingAs($user)
                ->get(route('settings.index'))
                ->assertOk()
                ->assertDontSee('user-menu', false)
                ->assertDontSee('data-lte-toggle="fullscreen"', false);

            $assertSingleLogoutInsideAccountMenu($settingsResponse->getContent());
        }

        $forbiddenResponse = $this->actingAs(User::factory()->viewer()->create())
            ->get(route('users.index'))
            ->assertForbidden()
            ->assertDontSee('user-menu', false)
            ->assertDontSee('data-lte-toggle="fullscreen"', false);

        $assertSingleLogoutInsideAccountMenu($forbiddenResponse->getContent());
    }
}
