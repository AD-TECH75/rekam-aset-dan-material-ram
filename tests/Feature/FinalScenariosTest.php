<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tes penerimaan akhir: satu tes untuk tiap skenario pada dokumen proyek,
 * ditambah satu tes alur lengkap dari awal sampai akhir.
 */
class FinalScenariosTest extends TestCase
{
    use RefreshDatabase;

    private function barangData(array $override = []): array
    {
        return array_merge([
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Kertas A4',
            'satuan' => 'rim',
            'stok_minimum' => 5,
        ], $override);
    }

    private function mutasiData(Barang $barang, array $override = []): array
    {
        return array_merge([
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Masuk',
            'jumlah' => 10,
            'tanggal' => '2026-11-24',
            'keperluan' => 'Uji skenario',
        ], $override);
    }

    private function mutasi(
        Barang $barang,
        string $jenis,
        int $jumlah,
        string $tanggal = '2026-11-10',
        ?string $keperluan = null
    ): MutasiStok {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal,
            'keperluan' => $keperluan,
        ]);
    }

    /** @return list<string> */
    private function filteredKeperluan(User $user, array $query = []): array
    {
        return $this->actingAs($user)
            ->get(route('mutasi.index', $query))
            ->assertOk()
            ->viewData('mutasi')
            ->getCollection()
            ->pluck('keperluan')
            ->sort()
            ->values()
            ->all();
    }

    // Skenario 1: semua halaman wajib login

    public function test_scenario_01_guest_is_redirected_to_login_on_every_page(): void
    {
        $barang = Barang::factory()->create();

        $pages = [
            'home', 'barang.index', 'barang.create', 'mutasi.index', 'mutasi.create',
            'rekap.index', 'chart.index', 'users.index', 'trash.index',
            'export.rekap.csv', 'export.riwayat.pdf',
        ];

        foreach ($pages as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }

        $this->get(route('barang.edit', $barang))->assertRedirect(route('login'));
        $this->post(route('barang.store'), $this->barangData())->assertRedirect(route('login'));
        $this->delete(route('barang.destroy', $barang))->assertRedirect(route('login'));

        $this->assertDatabaseCount('barang', 1);
        $this->assertNotSoftDeleted($barang);
    }

    // Skenario 2: login, password salah, akun nonaktif

    public function test_scenario_02_login_works_and_wrong_or_deactivated_accounts_fail(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);
        $credentials = ['email' => $user->email, 'password' => 'rahasia123'];

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), $credentials)->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $user->delete();

        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // Skenario 3: Viewer hanya bisa melihat

    public function test_scenario_03_viewer_can_only_view_data(): void
    {
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $mutasi = $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->viewer()->create());

        foreach (['home', 'barang.index', 'mutasi.index', 'rekap.index', 'chart.index'] as $name) {
            $this->get(route($name))->assertOk();
        }

        $this->post(route('barang.store'), $this->barangData(['kode_barang' => 'BRG-002']))->assertForbidden();
        $this->put(route('barang.update', $barang), $this->barangData(['nama_barang' => 'Diubah']))->assertForbidden();
        $this->delete(route('barang.destroy', $barang))->assertForbidden();
        $this->post(route('mutasi.store'), $this->mutasiData($barang))->assertForbidden();
        $this->put(route('mutasi.update', $mutasi), $this->mutasiData($barang, ['jumlah' => 99]))->assertForbidden();
        $this->delete(route('mutasi.destroy', $mutasi))->assertForbidden();

        foreach (['users.index', 'trash.index', 'export.rekap.csv', 'export.riwayat.csv'] as $name) {
            $this->get(route($name))->assertForbidden();
        }

        $this->assertDatabaseCount('barang', 1);
        $this->assertDatabaseCount('mutasi_stok', 1);
        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'nama_barang' => $barang->nama_barang]);
        $this->assertNotSoftDeleted($barang);
        $this->assertNotSoftDeleted($mutasi);
    }

    // Skenario 4: Teknisi

    public function test_scenario_04_technician_can_add_and_record_but_not_edit_or_delete(): void
    {
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $masuk = $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->technician()->create());

        // Boleh: tambah barang, catat transaksi, ekspor
        $this->post(route('barang.store'), $this->barangData(['kode_barang' => 'BRG-002']))
            ->assertRedirect(route('barang.index'));
        $this->assertDatabaseHas('barang', ['kode_barang' => 'BRG-002']);

        $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 3]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertSame(7, $barang->getSisaStok());

        $this->get(route('export.rekap.csv'))->assertOk()->assertDownload();

        // Tidak boleh: ubah/hapus transaksi, ubah/hapus barang, kelola pengguna
        $this->put(route('mutasi.update', $masuk), $this->mutasiData($barang, ['jumlah' => 99]))->assertForbidden();
        $this->delete(route('mutasi.destroy', $masuk))->assertForbidden();
        $this->put(route('barang.update', $barang), $this->barangData(['nama_barang' => 'Diubah']))->assertForbidden();
        $this->delete(route('barang.destroy', $barang))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();

        $this->assertDatabaseHas('mutasi_stok', ['id' => $masuk->id, 'jumlah' => 10]);
        $this->assertNotSoftDeleted($masuk);
        $this->assertNotSoftDeleted($barang);
    }

    // Skenario 5: Admin

    public function test_scenario_05_admin_can_edit_delete_and_manage_users(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = $this->mutasi($barang, 'Masuk', 10);
        $kosong = Barang::factory()->create();

        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('mutasi.update', $mutasi), $this->mutasiData($barang, ['jumlah' => 12]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertDatabaseHas('mutasi_stok', ['id' => $mutasi->id, 'jumlah' => 12]);

        $this->delete(route('mutasi.destroy', $mutasi))->assertRedirect(route('mutasi.index'));
        $this->assertSoftDeleted($mutasi);

        $this->delete(route('barang.destroy', $kosong))->assertRedirect(route('barang.index'));
        $this->assertSoftDeleted($kosong);

        $this->post(route('users.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.test',
            'role' => 'teknisi',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'baru@example.test')->firstOrFail();

        $this->put(route('users.update', $user), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'role' => 'viewer',
        ])->assertRedirect(route('users.index'));
        $this->assertSame('Nama Baru', $user->fresh()->name);

        $this->delete(route('users.destroy', $user))->assertRedirect(route('users.index'));
        $this->assertSoftDeleted($user);
    }

    // Skenario 6: kode barang unik hanya untuk data aktif

    public function test_scenario_06_kode_barang_is_unique_among_active_records_only(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('barang.store'), $this->barangData())->assertRedirect(route('barang.index'));

        $this->post(route('barang.store'), $this->barangData(['nama_barang' => 'Duplikat']))
            ->assertSessionHasErrors('kode_barang');
        $this->assertSame(1, Barang::where('kode_barang', 'BRG-001')->count());

        $lama = Barang::where('kode_barang', 'BRG-001')->firstOrFail();
        $this->delete(route('barang.destroy', $lama))->assertSessionHas('success');

        $this->post(route('barang.store'), $this->barangData(['nama_barang' => 'Pengganti']))
            ->assertRedirect(route('barang.index'));
        $this->assertSame(1, Barang::where('kode_barang', 'BRG-001')->count());
        $this->assertSame(2, Barang::withTrashed()->where('kode_barang', 'BRG-001')->count());

        $lain = Barang::factory()->create(['kode_barang' => 'BRG-002']);
        $this->put(route('barang.update', $lain), $this->barangData(['kode_barang' => 'BRG-001']))
            ->assertSessionHasErrors('kode_barang');
    }

    // Skenario 7: validasi jumlah dan jenis mutasi

    public function test_scenario_07_jumlah_and_jenis_mutasi_are_validated(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 100);

        $this->actingAs(User::factory()->admin()->create());

        foreach ([0, -5, 1.5, 'banyak', ''] as $jumlah) {
            $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jumlah' => $jumlah]))
                ->assertSessionHasErrors('jumlah');
        }

        foreach (['Lainnya', 'masuk', ''] as $jenis) {
            $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jenis_mutasi' => $jenis]))
                ->assertSessionHasErrors('jenis_mutasi');
        }

        $this->assertDatabaseCount('mutasi_stok', 1);

        $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jumlah' => 5]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertDatabaseCount('mutasi_stok', 2);
    }

    // Skenario 8: Keluar tidak boleh melebihi sisa stok

    public function test_scenario_08_keluar_exceeding_stock_is_rejected(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->technician()->create());

        $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 11]))
            ->assertSessionHasErrors('jumlah');
        $this->assertSame(10, $barang->getSisaStok());

        $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 10]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertSame(0, $barang->getSisaStok());

        $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 1]))
            ->assertSessionHasErrors('jumlah');
        $this->assertSame(0, $barang->getSisaStok());
    }

    // Skenario 9: saat edit, sisa stok dihitung tanpa transaksi yang diubah

    public function test_scenario_09_edit_uses_stock_without_the_edited_transaction(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 8); // sisa stok saat ini 2

        $this->actingAs(User::factory()->admin()->create());

        // 10 boleh, karena sisa stok tanpa transaksi ini adalah 10
        $this->put(route('mutasi.update', $keluar), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 10]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertDatabaseHas('mutasi_stok', ['id' => $keluar->id, 'jumlah' => 10]);

        // 11 melebihi 10
        $this->put(route('mutasi.update', $keluar), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 11]))
            ->assertSessionHasErrors('jumlah');
        $this->assertDatabaseHas('mutasi_stok', ['id' => $keluar->id, 'jumlah' => 10]);
    }

    // Skenario 10: barang dengan transaksi aktif tidak boleh dihapus

    public function test_scenario_10_barang_with_active_transactions_cannot_be_deleted(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('barang.destroy', $barang))->assertSessionHas('error');
        $this->assertNotSoftDeleted($barang);

        // Setelah transaksinya dihapus, barang boleh dihapus
        $this->delete(route('mutasi.destroy', $mutasi))->assertSessionHas('success');
        $this->delete(route('barang.destroy', $barang))->assertSessionHas('success');
        $this->assertSoftDeleted($barang);
    }

    // Skenario 11: soft delete dan perhitungan tidak memuat data terhapus

    public function test_scenario_11_deletions_are_soft_and_excluded_from_calculations(): void
    {
        $barang = Barang::factory()->create(['kode_barang' => 'A-1']);
        $this->mutasi($barang, 'Masuk', 20);
        $keluar = $this->mutasi($barang, 'Keluar', 5);

        $service = app(RekapService::class);
        $row = fn () => $service->getRekap()->firstWhere('kode_barang', 'A-1');

        $this->assertSame(15, $row()->sisa_stok);

        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('mutasi.destroy', $keluar));
        $this->assertSoftDeleted($keluar);
        $this->assertDatabaseHas('mutasi_stok', ['id' => $keluar->id]);
        $this->assertSame(20, $row()->sisa_stok);
        $this->assertSame(0, $row()->total_keluar);

        $terhapus = Barang::factory()->create(['kode_barang' => 'KODE-TERHAPUS']);
        $this->delete(route('barang.destroy', $terhapus));
        $this->assertSoftDeleted($terhapus);
        $this->assertDatabaseHas('barang', ['id' => $terhapus->id]);
        $this->assertNull($service->getRekap()->firstWhere('kode_barang', 'KODE-TERHAPUS'));

        $this->get(route('barang.index'))
            ->assertOk()
            ->assertDontSee('KODE-TERHAPUS');
    }

    // Skenario 12: rekap benar, barang tanpa transaksi tampil 0

    public function test_scenario_12_rekap_totals_and_zero_for_barang_without_transactions(): void
    {
        $a = Barang::factory()->create(['kode_barang' => 'A-1']);
        $b = Barang::factory()->create(['kode_barang' => 'B-1']);
        Barang::factory()->create(['kode_barang' => 'C-1']); // tanpa transaksi

        $this->mutasi($a, 'Masuk', 20);
        $this->mutasi($a, 'Keluar', 5);
        $this->mutasi($a, 'Masuk', 100)->delete();
        $this->mutasi($b, 'Masuk', 7);

        $rekap = app(RekapService::class)->getRekap()->keyBy('kode_barang');

        $this->assertSame([20, 5, 15], [$rekap['A-1']->total_masuk, $rekap['A-1']->total_keluar, $rekap['A-1']->sisa_stok]);
        $this->assertSame([7, 0, 7], [$rekap['B-1']->total_masuk, $rekap['B-1']->total_keluar, $rekap['B-1']->sisa_stok]);
        $this->assertSame([0, 0, 0], [$rekap['C-1']->total_masuk, $rekap['C-1']->total_keluar, $rekap['C-1']->sisa_stok]);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('rekap.index'))
            ->assertOk()
            ->assertViewHas('totals', ['total_masuk' => 27, 'total_keluar' => 5, 'sisa_stok' => 22]);
    }

    // Skenario 13: filter riwayat berdasarkan barang, jenis, dan tanggal

    public function test_scenario_13_history_can_be_filtered_by_barang_jenis_and_date(): void
    {
        $a = Barang::factory()->create();
        $b = Barang::factory()->create();

        $this->mutasi($a, 'Masuk', 5, '2026-11-01', 'A-masuk');
        $this->mutasi($a, 'Keluar', 2, '2026-11-10', 'A-keluar');
        $this->mutasi($b, 'Masuk', 3, '2026-11-20', 'B-masuk');
        $this->mutasi($a, 'Masuk', 9, '2026-11-05', 'A-terhapus')->delete();

        $viewer = User::factory()->viewer()->create();

        $this->assertSame(['A-keluar', 'A-masuk', 'B-masuk'], $this->filteredKeperluan($viewer));
        $this->assertSame(['A-keluar', 'A-masuk'], $this->filteredKeperluan($viewer, ['id_barang' => $a->id]));
        $this->assertSame(['A-keluar'], $this->filteredKeperluan($viewer, ['jenis_mutasi' => 'Keluar']));
        $this->assertSame(
            ['A-keluar'],
            $this->filteredKeperluan($viewer, ['tanggal_dari' => '2026-11-05', 'tanggal_sampai' => '2026-11-15'])
        );
        $this->assertSame(
            ['A-masuk'],
            $this->filteredKeperluan($viewer, [
                'id_barang' => $a->id,
                'jenis_mutasi' => 'Masuk',
                'tanggal_dari' => '2026-11-01',
                'tanggal_sampai' => '2026-11-30',
            ])
        );
    }

    // Skenario 14: restore, hak ekspor, dan penanda stok minimum

    public function test_scenario_14_restore_export_permissions_and_low_stock_marker(): void
    {
        $low = Barang::factory()->create(['kode_barang' => 'LOW-1', 'stok_minimum' => 10]);
        $this->mutasi($low, 'Masuk', 5); // 5 < 10 -> ditandai
        $ok = Barang::factory()->create(['kode_barang' => 'OK-1', 'stok_minimum' => 5]);
        $this->mutasi($ok, 'Masuk', 5); // 5 = 5 -> belum ditandai

        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('rekap.index'))->assertOk()->assertSee('table-danger');
        $this->get(route('home'))->assertOk()
            ->assertViewHas('lowStock', fn ($rows) => $rows->pluck('kode_barang')->all() === ['LOW-1']);

        // Restore barang dan transaksi
        $barang = Barang::factory()->create(['kode_barang' => 'DEL-1', 'stok_minimum' => 0]);
        $barang->delete();
        $this->post(route('trash.restore', ['type' => 'barang', 'id' => $barang->id]))->assertSessionHas('success');
        $this->assertNotSoftDeleted($barang);

        $mutasi = $this->mutasi($ok, 'Masuk', 3);
        $mutasi->delete();
        $this->post(route('trash.restore', ['type' => 'mutasi', 'id' => $mutasi->id]))->assertSessionHas('success');
        $this->assertNotSoftDeleted($mutasi);

        // Ekspor hanya untuk yang berhak; halaman data terhapus hanya untuk Admin
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('export.rekap.csv'))->assertForbidden();

        $this->actingAs(User::factory()->technician()->create());
        $this->get(route('export.rekap.csv'))->assertOk()->assertDownload();
        $this->get(route('trash.index'))->assertForbidden();
    }

    // Alur lengkap dari awal sampai akhir

    public function test_full_inventory_lifecycle_through_http(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('barang.store'), $this->barangData(['stok_minimum' => 5]))
            ->assertRedirect(route('barang.index'));
        $barang = Barang::where('kode_barang', 'BRG-001')->firstOrFail();

        $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jumlah' => 10]))
            ->assertRedirect(route('mutasi.index'));
        $this->post(route('mutasi.store'), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 8]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertSame(2, $barang->getSisaStok());

        // Sisa 2 < minimum 5 -> ditandai
        $this->get(route('home'))->assertViewHas('lowStock', fn ($rows) => $rows->count() === 1);

        $keluar = MutasiStok::where('jenis_mutasi', 'Keluar')->firstOrFail();
        $this->put(route('mutasi.update', $keluar), $this->mutasiData($barang, ['jenis_mutasi' => 'Keluar', 'jumlah' => 3]))
            ->assertRedirect(route('mutasi.index'));
        $this->assertSame(7, $barang->getSisaStok());

        // Sisa 7 >= minimum 5 -> tidak ditandai lagi
        $this->get(route('home'))->assertViewHas('lowStock', fn ($rows) => $rows->isEmpty());

        $this->delete(route('mutasi.destroy', $keluar))->assertSessionHas('success');
        $this->assertSame(10, $barang->getSisaStok());

        $this->get(route('rekap.index'))
            ->assertOk()
            ->assertViewHas('totals', ['total_masuk' => 10, 'total_keluar' => 0, 'sisa_stok' => 10]);
    }
}
