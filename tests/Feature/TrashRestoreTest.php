<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrashRestoreTest extends TestCase
{
    use RefreshDatabase;

    private function restoreUrl(string $type, int $id): string
    {
        return route('trash.restore', ['type' => $type, 'id' => $id]);
    }

    private function mutasi(Barang $barang, string $jenis, int $jumlah): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('trash.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_is_forbidden(): void
    {
        $barang = Barang::factory()->create();
        $barang->delete();

        foreach (['technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());

            $this->get(route('trash.index'))->assertForbidden();
            $this->get(route('trash.index', 'mutasi'))->assertForbidden();
            $this->post($this->restoreUrl('barang', $barang->id))->assertForbidden();
        }

        $this->assertSoftDeleted($barang);
    }

    public function test_unknown_type_returns_404(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/trash/lainnya')
            ->assertNotFound();
    }

    public function test_trash_lists_only_deleted_records_per_type(): void
    {
        Barang::factory()->create(['nama_barang' => 'Barang Aktif']);
        Barang::factory()->create(['nama_barang' => 'Barang Terhapus'])->delete();

        $barang = Barang::factory()->create();
        MutasiStok::factory()->create(['id_barang' => $barang->id, 'keperluan' => 'Transaksi aktif']);
        MutasiStok::factory()->create(['id_barang' => $barang->id, 'keperluan' => 'Transaksi terhapus'])->delete();

        User::factory()->create(['name' => 'Pengguna Aktif']);
        User::factory()->create(['name' => 'Pengguna Terhapus'])->delete();

        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('trash.index'))
            ->assertOk()
            ->assertSee('Barang Terhapus')
            ->assertDontSee('Barang Aktif');

        $this->get(route('trash.index', 'mutasi'))
            ->assertOk()
            ->assertSee('Transaksi terhapus')
            ->assertDontSee('Transaksi aktif');

        $this->get(route('trash.index', 'users'))
            ->assertOk()
            ->assertSee('Pengguna Terhapus')
            ->assertDontSee('Pengguna Aktif');
    }

    public function test_admin_can_restore_barang(): void
    {
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $barang->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post($this->restoreUrl('barang', $barang->id))
            ->assertRedirect(route('trash.index', 'barang'))
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted($barang);
    }

    public function test_restore_barang_with_active_duplicate_code_is_rejected(): void
    {
        $lama = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $lama->delete();
        Barang::factory()->create(['kode_barang' => 'BRG-001']);

        $this->actingAs(User::factory()->admin()->create())
            ->post($this->restoreUrl('barang', $lama->id))
            ->assertRedirect(route('trash.index', 'barang'))
            ->assertSessionHas('error');

        $this->assertSoftDeleted($lama);
    }

    public function test_admin_can_restore_transaction_and_stock_returns(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = $this->mutasi($barang, 'Masuk', 10);
        $mutasi->delete();

        $this->assertSame(0, $barang->getSisaStok());

        $this->actingAs(User::factory()->admin()->create())
            ->post($this->restoreUrl('mutasi', $mutasi->id))
            ->assertRedirect(route('trash.index', 'mutasi'))
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted($mutasi);
        $this->assertSame(10, $barang->getSisaStok());
    }

    public function test_restore_that_makes_stock_negative_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $masuk = $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 8);
        $keluar->delete();
        $masuk->delete();

        $this->actingAs(User::factory()->admin()->create());

        // Keluar 8 tanpa stok masuk -> sisa stok -8 -> ditolak
        $this->post($this->restoreUrl('mutasi', $keluar->id))
            ->assertSessionHas('error');
        $this->assertSoftDeleted($keluar);

        // Urutan yang benar: pulihkan Masuk dulu, baru Keluar
        $this->post($this->restoreUrl('mutasi', $masuk->id))->assertSessionHas('success');
        $this->post($this->restoreUrl('mutasi', $keluar->id))->assertSessionHas('success');

        $this->assertSame(2, $barang->getSisaStok());
    }

    public function test_restore_transaction_of_deleted_barang_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = $this->mutasi($barang, 'Masuk', 10);
        $mutasi->delete();
        $barang->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post($this->restoreUrl('mutasi', $mutasi->id))
            ->assertRedirect(route('trash.index', 'mutasi'))
            ->assertSessionHas('error');

        $this->assertSoftDeleted($mutasi);
    }

    public function test_admin_can_restore_user(): void
    {
        $user = User::factory()->viewer()->create();
        $user->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post($this->restoreUrl('users', $user->id))
            ->assertRedirect(route('trash.index', 'users'))
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted($user);
    }

    public function test_restoring_active_or_unknown_record_returns_404(): void
    {
        $barang = Barang::factory()->create();

        $this->actingAs(User::factory()->admin()->create());

        $this->post($this->restoreUrl('barang', $barang->id))->assertNotFound();
        $this->post($this->restoreUrl('barang', 99999))->assertNotFound();
    }
}
