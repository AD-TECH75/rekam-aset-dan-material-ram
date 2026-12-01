<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiBehaviorTest extends TestCase
{
    use RefreshDatabase;

    public function test_flash_messages_use_bootstrap_5_dismiss_and_auto_hide(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->withSession(['success' => 'Data tersimpan.', 'error' => 'Terjadi masalah.'])
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('Data tersimpan.')
            ->assertSee('Terjadi masalah.')
            ->assertSee('data-bs-dismiss="alert"', false)
            ->assertSee('btn-close', false)
            ->assertSee('data-auto-dismiss', false)
            ->assertDontSee('data-dismiss="alert"', false);
    }

    public function test_navbar_has_theme_toggle_and_no_name_role_label(): void
    {
        $this->actingAs(User::factory()->technician()->create(['name' => 'Budi Teknisi']))
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="theme-toggle"', false)
            ->assertSee(route('logout'))
            ->assertDontSee('navbar-text', false);
    }

    public function test_actions_column_is_hidden_for_users_without_permission(): void
    {
        $barang = Barang::factory()->create();
        MutasiStok::factory()->create(['id_barang' => $barang->id]);

        foreach (['viewer', 'technician'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());

            $this->get(route('barang.index'))->assertOk()->assertDontSee('col-actions', false);
            $this->get(route('mutasi.index'))->assertOk()->assertDontSee('col-actions', false);
        }
    }

    public function test_actions_column_is_shown_for_admin(): void
    {
        $barang = Barang::factory()->create();
        MutasiStok::factory()->create(['id_barang' => $barang->id]);

        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('barang.index'))->assertOk()->assertSee('col-actions', false);
        $this->get(route('mutasi.index'))->assertOk()->assertSee('col-actions', false);
    }
}
