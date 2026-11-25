<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MutasiStokTest extends TestCase
{
    use RefreshDatabase;

    private function mutasi(Barang $barang, string $jenis, int $jumlah): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
        ]);
    }

    private function payload(Barang $barang, array $override = []): array
    {
        return array_merge([
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Masuk',
            'jumlah' => 10,
            'tanggal' => '2026-11-24',
            'keperluan' => 'Pengadaan awal',
        ], $override);
    }

    // ---------- Kalkulasi sisa stok ----------

    public function test_sisa_stok_is_zero_without_transactions(): void
    {
        $this->assertSame(0, Barang::factory()->create()->getSisaStok());
    }

    public function test_sisa_stok_ignores_soft_deleted_and_other_barang(): void
    {
        $a = Barang::factory()->create();
        $b = Barang::factory()->create();

        $this->mutasi($a, 'Masuk', 20);
        $this->mutasi($a, 'Keluar', 5);
        $this->mutasi($a, 'Masuk', 100)->delete();
        $this->mutasi($a, 'Keluar', 50)->delete();
        $this->mutasi($b, 'Masuk', 7);

        $this->assertSame(15, $a->getSisaStok());
        $this->assertSame(7, $b->getSisaStok());
    }

    public function test_sisa_stok_can_exclude_one_transaction(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 8);

        $this->assertSame(2, $barang->getSisaStok());
        $this->assertSame(10, $barang->getSisaStok($keluar->id));
    }

    // ---------- Akses ----------

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('mutasi.index'))->assertRedirect(route('login'));
    }

    public function test_all_roles_can_view_list(): void
    {
        $barang = Barang::factory()->create(['nama_barang' => 'Tinta Printer']);
        $this->mutasi($barang, 'Masuk', 3);

        foreach (['admin', 'technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('mutasi.index'))
                ->assertOk()
                ->assertSee('Tinta Printer');
        }
    }

    public function test_viewer_cannot_create_edit_or_delete(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = $this->mutasi($barang, 'Masuk', 10);
        $this->actingAs(User::factory()->viewer()->create());

        $this->get(route('mutasi.create'))->assertForbidden();
        $this->post(route('mutasi.store'), $this->payload($barang))->assertForbidden();
        $this->get(route('mutasi.edit', $mutasi))->assertForbidden();
        $this->put(route('mutasi.update', $mutasi), $this->payload($barang, ['jumlah' => 99]))->assertForbidden();
        $this->delete(route('mutasi.destroy', $mutasi))->assertForbidden();

        $this->assertDatabaseCount('mutasi_stok', 1);
        $this->assertDatabaseHas('mutasi_stok', ['id' => $mutasi->id, 'jumlah' => 10]);
        $this->assertNotSoftDeleted($mutasi);
    }

    public function test_technician_can_create_but_not_edit_or_delete(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = $this->mutasi($barang, 'Masuk', 10);
        $this->actingAs(User::factory()->technician()->create());

        $this->get(route('mutasi.create'))->assertOk();
        $this->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 4]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertDatabaseCount('mutasi_stok', 2);

        $this->get(route('mutasi.edit', $mutasi))->assertForbidden();
        $this->put(route('mutasi.update', $mutasi), $this->payload($barang, ['jumlah' => 99]))->assertForbidden();
        $this->delete(route('mutasi.destroy', $mutasi))->assertForbidden();

        $this->assertDatabaseHas('mutasi_stok', ['id' => $mutasi->id, 'jumlah' => 10]);
        $this->assertNotSoftDeleted($mutasi);
    }

    public function test_action_buttons_follow_role(): void
    {
        $mutasi = $this->mutasi(Barang::factory()->create(), 'Masuk', 10);
        $editUrl = route('mutasi.edit', $mutasi);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('mutasi.index'))
            ->assertDontSee('Tambah Transaksi')
            ->assertDontSee($editUrl);

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('mutasi.index'))
            ->assertSee('Tambah Transaksi')
            ->assertDontSee($editUrl);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('mutasi.index'))
            ->assertSee('Tambah Transaksi')
            ->assertSee($editUrl);
    }

    // ---------- Validasi input ----------

    public function test_valid_masuk_is_saved(): void
    {
        $barang = Barang::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('mutasi.store'), $this->payload($barang))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('mutasi_stok', [
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Masuk',
            'jumlah' => 10,
            'keperluan' => 'Pengadaan awal',
        ]);
    }

    public function test_keperluan_is_optional(): void
    {
        $barang = Barang::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('mutasi.store'), $this->payload($barang, ['keperluan' => '']))
            ->assertRedirect(route('mutasi.index'));

        $this->assertDatabaseHas('mutasi_stok', ['id_barang' => $barang->id, 'keperluan' => null]);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $cases = [
            ['id_barang', ''],
            ['id_barang', 99999],
            ['jenis_mutasi', ''],
            ['jenis_mutasi', 'Lainnya'],
            ['jumlah', ''],
            ['jumlah', 0],
            ['jumlah', -3],
            ['jumlah', 1.5],
            ['jumlah', 'abc'],
            ['tanggal', ''],
            ['tanggal', 'bukan-tanggal'],
            ['tanggal', '2026-13-45'],
        ];

        foreach ($cases as [$field, $value]) {
            $this->post(route('mutasi.store'), $this->payload($barang, [$field => $value]))
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('mutasi_stok', 0);
    }

    public function test_soft_deleted_barang_cannot_be_chosen(): void
    {
        $barang = Barang::factory()->create();
        $barang->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('mutasi.store'), $this->payload($barang))
            ->assertSessionHasErrors('id_barang');

        $this->assertDatabaseCount('mutasi_stok', 0);
    }

    // ---------- Validasi stok Keluar ----------

    public function test_keluar_within_stock_is_accepted(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->technician()->create())
            ->post(route('mutasi.store'), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 4]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(6, $barang->getSisaStok());
    }

    public function test_keluar_equal_to_stock_is_accepted(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('mutasi.store'), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 10]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(0, $barang->getSisaStok());
    }

    public function test_keluar_exceeding_stock_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->technician()->create())
            ->post(route('mutasi.store'), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 11]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('mutasi_stok', 1);
    }

    public function test_keluar_for_barang_without_transactions_is_rejected(): void
    {
        $barang = Barang::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('mutasi.store'), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 1]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('mutasi_stok', 0);
    }

    public function test_soft_deleted_transactions_do_not_count_for_stock(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10)->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('mutasi.store'), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 5]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('mutasi_stok', 1);
    }

    // ---------- Edit ----------

    public function test_admin_can_edit_fields(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('mutasi.update', $mutasi), $this->payload($barang, [
                'jumlah' => 12,
                'tanggal' => '2026-11-20',
                'keperluan' => 'Koreksi',
            ]))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('mutasi_stok', [
            'id' => $mutasi->id,
            'jumlah' => 12,
            'keperluan' => 'Koreksi',
        ]);
    }

    public function test_edit_keluar_uses_stock_without_the_edited_transaction(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 8); // sisa stok saat ini 2
        $admin = User::factory()->admin()->create();

        // 10 boleh, karena sisa tanpa transaksi ini adalah 10
        $this->actingAs($admin)
            ->put(route('mutasi.update', $keluar), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 10]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertDatabaseHas('mutasi_stok', ['id' => $keluar->id, 'jumlah' => 10]);

        // 11 melebihi 10
        $this->actingAs($admin)
            ->put(route('mutasi.update', $keluar), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 11]))
            ->assertSessionHasErrors('jumlah');
        $this->assertDatabaseHas('mutasi_stok', ['id' => $keluar->id, 'jumlah' => 10]);
    }

    public function test_edit_masuk_that_makes_stock_negative_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $masuk = $this->mutasi($barang, 'Masuk', 10);
        $this->mutasi($barang, 'Keluar', 8);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('mutasi.update', $masuk), $this->payload($barang, ['jumlah' => 5]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('mutasi_stok', ['id' => $masuk->id, 'jumlah' => 10]);
    }

    public function test_edit_masuk_to_keluar_that_breaks_stock_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $masuk = $this->mutasi($barang, 'Masuk', 10);
        $this->mutasi($barang, 'Keluar', 8);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('mutasi.update', $masuk), $this->payload($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 10]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('mutasi_stok', ['id' => $masuk->id, 'jenis_mutasi' => 'Masuk']);
    }

    public function test_moving_keluar_to_barang_without_stock_is_rejected(): void
    {
        $a = Barang::factory()->create();
        $b = Barang::factory()->create();
        $this->mutasi($a, 'Masuk', 10);
        $keluar = $this->mutasi($a, 'Keluar', 5);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('mutasi.update', $keluar), $this->payload($b, ['jenis_mutasi' => 'Keluar', 'jumlah' => 5]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('mutasi_stok', ['id' => $keluar->id, 'id_barang' => $a->id]);
    }

    public function test_moving_masuk_away_from_barang_with_keluar_is_rejected(): void
    {
        $a = Barang::factory()->create();
        $b = Barang::factory()->create();
        $masuk = $this->mutasi($a, 'Masuk', 10);
        $this->mutasi($a, 'Keluar', 8);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('mutasi.update', $masuk), $this->payload($b, ['jenis_mutasi' => 'Masuk', 'jumlah' => 10]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('mutasi_stok', ['id' => $masuk->id, 'id_barang' => $a->id]);
    }

    // ---------- Hapus ----------

    public function test_admin_delete_is_soft_delete_and_returns_stock(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 8);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('mutasi.destroy', $keluar))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($keluar);
        $this->assertSame(10, $barang->getSisaStok());
    }

    public function test_delete_masuk_that_makes_stock_negative_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $masuk = $this->mutasi($barang, 'Masuk', 10);
        $this->mutasi($barang, 'Keluar', 8);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('mutasi.destroy', $masuk))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($masuk);
    }

    public function test_soft_deleted_transaction_is_hidden_and_not_editable(): void
    {
        $barang = Barang::factory()->create();
        $lama = MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Masuk',
            'jumlah' => 3,
            'keperluan' => 'Catatan lama',
        ]);
        MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Masuk',
            'jumlah' => 4,
            'keperluan' => 'Catatan baru',
        ]);
        $lama->delete();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('mutasi.index'))
            ->assertSee('Catatan baru')
            ->assertDontSee('Catatan lama');

        $this->actingAs($admin)
            ->get(route('mutasi.edit', $lama))
            ->assertNotFound();
    }
}
