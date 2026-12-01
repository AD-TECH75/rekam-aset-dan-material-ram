<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MutasiStokFilterTest extends TestCase
{
    use RefreshDatabase;

    private Barang $a;

    private Barang $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Barang::factory()->create(['kode_barang' => 'A-1']);
        $this->b = Barang::factory()->create(['kode_barang' => 'B-1']);

        $this->make($this->a, 'Masuk', '2026-11-01', 'A-masuk-awal');
        $this->make($this->a, 'Keluar', '2026-11-10', 'A-keluar-tengah');
        $this->make($this->b, 'Masuk', '2026-11-20', 'B-masuk-akhir');
        $this->make($this->a, 'Masuk', '2026-11-05', 'A-terhapus')->delete();
    }

    private function make(Barang $barang, string $jenis, string $tanggal, string $keperluan): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => 1,
            'tanggal' => $tanggal,
            'keperluan' => $keperluan,
        ]);
    }

    /** Daftar keperluan hasil filter, diurutkan agar mudah dibandingkan */
    private function filteredKeperluan(array $query = []): array
    {
        $response = $this->actingAs(User::factory()->viewer()->create())
            ->get(route('mutasi.index', $query))
            ->assertOk();

        return $response->viewData('mutasi')
            ->getCollection()
            ->pluck('keperluan')
            ->sort()
            ->values()
            ->all();
    }

    public function test_without_filter_shows_all_active_transactions(): void
    {
        $this->assertSame(
            ['A-keluar-tengah', 'A-masuk-awal', 'B-masuk-akhir'],
            $this->filteredKeperluan()
        );
    }

    public function test_filter_by_barang(): void
    {
        $this->assertSame(
            ['A-keluar-tengah', 'A-masuk-awal'],
            $this->filteredKeperluan(['id_barang' => $this->a->id])
        );
    }

    public function test_filter_by_jenis(): void
    {
        $this->assertSame(['A-keluar-tengah'], $this->filteredKeperluan(['jenis_mutasi' => 'Keluar']));
    }

    public function test_filter_by_start_date_is_inclusive(): void
    {
        $this->assertSame(
            ['A-keluar-tengah', 'B-masuk-akhir'],
            $this->filteredKeperluan(['tanggal_dari' => '2026-11-10'])
        );
    }

    public function test_filter_by_end_date_is_inclusive(): void
    {
        $this->assertSame(
            ['A-keluar-tengah', 'A-masuk-awal'],
            $this->filteredKeperluan(['tanggal_sampai' => '2026-11-10'])
        );
    }

    public function test_filter_by_date_range(): void
    {
        $this->assertSame(
            ['A-keluar-tengah'],
            $this->filteredKeperluan(['tanggal_dari' => '2026-11-05', 'tanggal_sampai' => '2026-11-15'])
        );
    }

    public function test_combined_filters(): void
    {
        $this->assertSame(
            ['A-masuk-awal'],
            $this->filteredKeperluan([
                'id_barang' => $this->a->id,
                'jenis_mutasi' => 'Masuk',
                'tanggal_dari' => '2026-11-01',
                'tanggal_sampai' => '2026-11-30',
            ])
        );
    }

    public function test_empty_result_shows_message(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('mutasi.index', ['id_barang' => $this->b->id, 'jenis_mutasi' => 'Keluar']))
            ->assertOk()
            ->assertSee('Belum ada transaksi');
    }

    public function test_invalid_filters_redirect_back_with_errors(): void
    {
        $viewer = User::factory()->viewer()->create();

        $cases = [
            ['jenis_mutasi', ['jenis_mutasi' => 'Lainnya']],
            ['id_barang', ['id_barang' => 99999]],
            ['tanggal_dari', ['tanggal_dari' => '2026-13-45']],
            ['tanggal_sampai', ['tanggal_sampai' => 'bukan-tanggal']],
            ['tanggal_sampai', ['tanggal_dari' => '2026-11-20', 'tanggal_sampai' => '2026-11-10']],
        ];

        foreach ($cases as [$field, $query]) {
            $this->actingAs($viewer)
                ->get(route('mutasi.index', $query))
                ->assertRedirect(route('mutasi.index'))
                ->assertSessionHasErrors($field);
        }
    }

    public function test_pagination_keeps_filter_in_query_string(): void
    {
        MutasiStok::factory()->count(16)->masuk()->create([
            'id_barang' => $this->a->id,
            'keperluan' => 'banyak',
        ]);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('mutasi.index', ['id_barang' => $this->a->id]))
            ->assertOk()
            ->assertSee('page=2')
            ->assertSee('id_barang='.$this->a->id);
    }

    public function test_search_matches_keperluan_and_barang_kode_or_nama(): void
    {
        $this->assertSame(['A-keluar-tengah'], $this->filteredKeperluan(['search' => 'tengah']));
        $this->assertSame(['B-masuk-akhir'], $this->filteredKeperluan(['search' => 'b-1']));
        $this->assertSame(['A-keluar-tengah', 'A-masuk-awal'], $this->filteredKeperluan(['search' => $this->a->nama_barang]));
    }

    public function test_sort_orders_transactions_by_tanggal_jenis_jumlah_and_barang(): void
    {
        $viewer = User::factory()->viewer()->create();

        $ordered = fn (array $query) => $this->actingAs($viewer)
            ->get(route('mutasi.index', $query))
            ->assertOk()
            ->viewData('mutasi')
            ->getCollection()
            ->pluck('keperluan')
            ->all();

        // Default: tanggal desc
        $this->assertSame(['B-masuk-akhir', 'A-keluar-tengah', 'A-masuk-awal'], $ordered([]));

        // Tanggal asc
        $this->assertSame(['A-masuk-awal', 'A-keluar-tengah', 'B-masuk-akhir'], $ordered(['sort' => 'tanggal', 'direction' => 'asc']));

        // Jenis asc (Keluar < Masuk)
        $this->assertSame(['A-keluar-tengah', 'B-masuk-akhir', 'A-masuk-awal'], $ordered(['sort' => 'jenis_mutasi', 'direction' => 'asc']));

        // Barang by nama_barang asc/desc
        $this->a->update(['nama_barang' => 'Alpha']);
        $this->b->update(['nama_barang' => 'Zulu']);
        $this->assertSame(['A-keluar-tengah', 'A-masuk-awal', 'B-masuk-akhir'], $ordered(['sort' => 'barang', 'direction' => 'asc']));
        $this->assertSame(['B-masuk-akhir', 'A-keluar-tengah', 'A-masuk-awal'], $ordered(['sort' => 'barang', 'direction' => 'desc']));
    }

    public function test_sort_by_jumlah_orders_numerically(): void
    {
        $this->make($this->a, 'Masuk', '2026-11-25', 'jumlah-20')->update(['jumlah' => 20]);
        $this->make($this->a, 'Masuk', '2026-11-26', 'jumlah-5')->update(['jumlah' => 5]);

        $keperluan = $this->actingAs(User::factory()->viewer()->create())
            ->get(route('mutasi.index', ['sort' => 'jumlah', 'direction' => 'desc']))
            ->assertOk()
            ->viewData('mutasi')
            ->getCollection()
            ->pluck('keperluan')
            ->all();

        $this->assertSame('jumlah-20', $keperluan[0]);
        $this->assertSame('jumlah-5', $keperluan[1]);
    }

    public function test_invalid_search_sort_or_direction_redirects_with_indonesian_error(): void
    {
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)
            ->get(route('mutasi.index', ['sort' => 'kolom_palsu']))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHasErrors(['sort' => 'Kolom pengurutan transaksi tidak valid.']);

        $this->actingAs($viewer)
            ->get(route('mutasi.index', ['direction' => 'acak']))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHasErrors(['direction' => 'Arah pengurutan tidak valid.']);
    }

    public function test_pagination_and_export_links_keep_search_and_sort(): void
    {
        MutasiStok::factory()->count(16)->masuk()->create([
            'id_barang' => $this->a->id,
            'keperluan' => 'rutin lab',
        ]);

        $query = ['search' => 'rutin', 'sort' => 'jumlah', 'direction' => 'asc'];

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('mutasi.index', $query))
            ->assertOk()
            ->assertSee('page=2')
            ->assertSee('search=rutin')
            ->assertSee('sort=jumlah')
            ->assertSee('direction=asc')
            ->assertSee(route('export.riwayat.csv', $query))
            ->assertSee(route('export.riwayat.pdf', $query));
    }
}
