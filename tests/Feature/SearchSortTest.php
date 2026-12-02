<?php

namespace Tests\Feature;

use App\Http\Requests\BarangFilterRequest;
use App\Http\Requests\MutasiStokFilterRequest;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SearchSortTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Preloader ----------

    public function test_authenticated_pages_do_not_render_adminlte_preloader(): void
    {
        $admin = User::factory()->admin()->create();
        $barang = Barang::factory()->create();
        MutasiStok::factory()->masuk()->create(['id_barang' => $barang->id]);

        $urls = [
            route('home'),
            route('barang.index'),
            route('mutasi.index'),
            route('rekap.index'),
            route('chart.index'),
            route('users.index'),
            route('trash.index', 'barang'),
            route('trash.index', 'mutasi'),
            route('trash.index', 'users'),
            route('activity-logs.index'),
            route('settings.index'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertDontSee('id="adminlte-preloader"', false);
        }
    }

    // ---------- Barang: default, sort semua kolom, numerik, secondary id ----------

    public function test_barang_default_and_all_allowed_columns_sort_correctly(): void
    {
        $viewer = User::factory()->viewer()->create();

        $b1 = Barang::factory()->create(['kode_barang' => 'BRG-02', 'nama_barang' => 'Mouse', 'satuan' => 'unit', 'stok_minimum' => 10]);
        $b2 = Barang::factory()->create(['kode_barang' => 'BRG-01', 'nama_barang' => 'Adaptor', 'satuan' => 'buah', 'stok_minimum' => 2]);
        $b3 = Barang::factory()->create(['kode_barang' => 'BRG-03', 'nama_barang' => 'Kabel', 'satuan' => 'roll', 'stok_minimum' => 25]);
        $b4 = Barang::factory()->create(['kode_barang' => 'BRG-04', 'nama_barang' => 'Kabel', 'satuan' => 'box', 'stok_minimum' => 5]);

        $ids = fn (array $query = []) => $this->actingAs($viewer)
            ->get(route('barang.index', $query))
            ->assertOk()
            ->viewData('barang')
            ->getCollection()
            ->pluck('id')
            ->all();

        // Default: kode_barang asc, id asc
        $this->assertSame([$b2->id, $b1->id, $b3->id, $b4->id], $ids());

        // Semua kolom di-whitelist: asc dan desc
        $this->assertSame([$b2->id, $b1->id, $b3->id, $b4->id], $ids(['sort' => 'kode_barang', 'direction' => 'asc']));
        $this->assertSame([$b4->id, $b3->id, $b1->id, $b2->id], $ids(['sort' => 'kode_barang', 'direction' => 'desc']));

        // nama_barang sama ('Kabel') -> secondary sort berdasarkan id
        $this->assertSame([$b2->id, $b3->id, $b4->id, $b1->id], $ids(['sort' => 'nama_barang', 'direction' => 'asc']));
        $this->assertSame([$b1->id, $b4->id, $b3->id, $b2->id], $ids(['sort' => 'nama_barang', 'direction' => 'desc']));

        $this->assertSame([$b4->id, $b2->id, $b3->id, $b1->id], $ids(['sort' => 'satuan', 'direction' => 'asc']));
        $this->assertSame([$b1->id, $b3->id, $b2->id, $b4->id], $ids(['sort' => 'satuan', 'direction' => 'desc']));

        // Urut numerik stok_minimum (2 < 5 < 10 < 25, bukan leksikografis "10" < "2")
        $this->assertSame([$b2->id, $b4->id, $b1->id, $b3->id], $ids(['sort' => 'stok_minimum', 'direction' => 'asc']));
        $this->assertSame([$b3->id, $b1->id, $b4->id, $b2->id], $ids(['sort' => 'stok_minimum', 'direction' => 'desc']));
    }

    // ---------- Mutasi: default, sort semua kolom, numerik, secondary id ----------

    public function test_mutasi_default_and_all_allowed_columns_sort_correctly(): void
    {
        $viewer = User::factory()->viewer()->create();

        $alpha = Barang::factory()->create(['kode_barang' => 'A-01', 'nama_barang' => 'Alpha']);
        $zulu = Barang::factory()->create(['kode_barang' => 'Z-01', 'nama_barang' => 'Zulu']);

        $m1 = MutasiStok::factory()->create(['id_barang' => $alpha->id, 'jenis_mutasi' => 'Masuk', 'jumlah' => 2, 'tanggal' => '2026-11-01', 'keperluan' => 'M1']);
        $m2 = MutasiStok::factory()->create(['id_barang' => $zulu->id, 'jenis_mutasi' => 'Keluar', 'jumlah' => 25, 'tanggal' => '2026-11-10', 'keperluan' => 'M2']);
        $m3 = MutasiStok::factory()->create(['id_barang' => $alpha->id, 'jenis_mutasi' => 'Masuk', 'jumlah' => 10, 'tanggal' => '2026-11-10', 'keperluan' => 'M3']);

        $ids = fn (array $query = []) => $this->actingAs($viewer)
            ->get(route('mutasi.index', $query))
            ->assertOk()
            ->viewData('mutasi')
            ->getCollection()
            ->pluck('id')
            ->all();

        // Default: tanggal desc, id desc (m3 tanggal 10 id lebih besar dari m2)
        $this->assertSame([$m3->id, $m2->id, $m1->id], $ids());

        // tanggal asc & desc
        $this->assertSame([$m1->id, $m2->id, $m3->id], $ids(['sort' => 'tanggal', 'direction' => 'asc']));
        $this->assertSame([$m3->id, $m2->id, $m1->id], $ids(['sort' => 'tanggal', 'direction' => 'desc']));

        // barang asc & desc (tie-break tanggal desc, id desc)
        $this->assertSame([$m3->id, $m1->id, $m2->id], $ids(['sort' => 'barang', 'direction' => 'asc']));
        $this->assertSame([$m2->id, $m3->id, $m1->id], $ids(['sort' => 'barang', 'direction' => 'desc']));

        // jenis_mutasi asc (Keluar < Masuk) & desc
        $this->assertSame([$m2->id, $m3->id, $m1->id], $ids(['sort' => 'jenis_mutasi', 'direction' => 'asc']));
        $this->assertSame([$m3->id, $m1->id, $m2->id], $ids(['sort' => 'jenis_mutasi', 'direction' => 'desc']));

        // jumlah numerik (2 < 10 < 25, bukan "10" < "2")
        $this->assertSame([$m1->id, $m3->id, $m2->id], $ids(['sort' => 'jumlah', 'direction' => 'asc']));
        $this->assertSame([$m2->id, $m3->id, $m1->id], $ids(['sort' => 'jumlah', 'direction' => 'desc']));
    }

    // ---------- Invalid sort/direction & SQL injection payloads ----------

    public function test_invalid_sort_direction_and_sql_injection_payloads_do_not_error_and_fallback_to_default(): void
    {
        $viewer = User::factory()->viewer()->create();

        $b1 = Barang::factory()->create(['kode_barang' => 'BRG-B']);
        $b2 = Barang::factory()->create(['kode_barang' => 'BRG-A']);
        $m1 = MutasiStok::factory()->create(['id_barang' => $b1->id, 'tanggal' => '2026-11-01']);
        $m2 = MutasiStok::factory()->create(['id_barang' => $b2->id, 'tanggal' => '2026-11-15']);

        $payloads = [
            ['sort' => 'kolom_tidak_dikenal'],
            ['sort' => 'id;drop table users--'],
            ['direction' => 'dir=DESC;--'],
            ['sort' => 'id;drop table users--', 'direction' => 'dir=DESC;--'],
            ['sort' => ['kode_barang']],
            ['direction' => ['asc']],
        ];

        foreach ($payloads as $query) {
            $barangResponse = $this->actingAs($viewer)->get(route('barang.index', $query));
            $this->assertTrue(in_array($barangResponse->getStatusCode(), [200, 302], true));
            $this->assertNotSame(500, $barangResponse->getStatusCode());

            $barangPage = $this->actingAs($viewer)->followingRedirects()->get(route('barang.index', $query));
            $barangPage->assertOk();
            $this->assertSame(
                [$b2->id, $b1->id],
                $barangPage->viewData('barang')->getCollection()->pluck('id')->all()
            );

            $mutasiResponse = $this->actingAs($viewer)->get(route('mutasi.index', $query));
            $this->assertTrue(in_array($mutasiResponse->getStatusCode(), [200, 302], true));
            $this->assertNotSame(500, $mutasiResponse->getStatusCode());

            $mutasiPage = $this->actingAs($viewer)->followingRedirects()->get(route('mutasi.index', $query));
            $mutasiPage->assertOk();
            $this->assertSame(
                [$m2->id, $m1->id],
                $mutasiPage->viewData('mutasi')->getCollection()->pluck('id')->all()
            );
        }

        // Direct model scope fallback (tanpa FormRequest) juga mengabaikan payload dan memakai default
        $this->assertSame(
            [$b2->id, $b1->id],
            Barang::query()->sort(['sort' => 'id;drop table users--', 'direction' => 'dir=DESC;--'])->pluck('id')->all()
        );
        $this->assertSame(
            [$m2->id, $m1->id],
            MutasiStok::query()->sort(['sort' => 'id;drop table users--', 'direction' => 'dir=DESC;--'])->pluck('id')->all()
        );

        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('barang'));
        $this->assertTrue(Schema::hasTable('mutasi_stok'));
    }

    // ---------- Pencarian: case-insensitive, trim, literal wildcard & escape ----------

    public function test_search_is_case_insensitive_trimmed_and_escapes_like_wildcards(): void
    {
        $viewer = User::factory()->viewer()->create();

        $bNormal = Barang::factory()->create(['kode_barang' => 'KRT-01', 'nama_barang' => 'Kertas A4', 'satuan' => 'rim', 'stok_minimum' => 777]);
        $bPercent = Barang::factory()->create(['kode_barang' => 'KBL-02', 'nama_barang' => 'Kabel 100% Tembaga', 'satuan' => 'meter']);
        $bUnderscore = Barang::factory()->create(['kode_barang' => 'PRT_03', 'nama_barang' => 'Port LAN', 'satuan' => 'pcs']);
        $bBackslash = Barang::factory()->create(['kode_barang' => 'PTH-04', 'nama_barang' => 'Folder C:\\Lab', 'satuan' => 'box']);

        $mNormal = MutasiStok::factory()->create(['id_barang' => $bNormal->id, 'keperluan' => 'Cetak Modul', 'jumlah' => 888]);
        $mPercent = MutasiStok::factory()->create(['id_barang' => $bPercent->id, 'keperluan' => 'Diskon 50%']);
        $mUnderscore = MutasiStok::factory()->create(['id_barang' => $bUnderscore->id, 'keperluan' => 'Lab_Komputer']);
        $mBackslash = MutasiStok::factory()->create(['id_barang' => $bBackslash->id, 'keperluan' => 'Path D:\\Arsip']);

        $searchBarang = fn (string $term) => $this->actingAs($viewer)
            ->get(route('barang.index', ['search' => $term]))
            ->assertOk()
            ->viewData('barang')
            ->getCollection()
            ->pluck('id')
            ->all();

        $searchMutasi = fn (string $term) => $this->actingAs($viewer)
            ->get(route('mutasi.index', ['search' => $term]))
            ->assertOk()
            ->viewData('mutasi')
            ->getCollection()
            ->pluck('id')
            ->all();

        // Barang: case-insensitive & trimmed
        $this->assertSame([$bNormal->id], $searchBarang('  KERTAS a4  '));
        $this->assertSame([$bNormal->id], $searchBarang('krt-01'));
        $this->assertSame([$bNormal->id], $searchBarang('RIM'));
        // Kolom stok_minimum tidak ikut dicari
        $this->assertSame([], $searchBarang('777'));

        // Barang: wildcard %, _, dan escape \ diperlakukan literal
        $this->assertSame([$bPercent->id], $searchBarang('%'));
        $this->assertSame([$bUnderscore->id], $searchBarang('_'));
        $this->assertSame([$bBackslash->id], $searchBarang('\\'));

        // Mutasi: case-insensitive & trimmed pada keperluan, kode_barang, nama_barang
        $this->assertSame([$mNormal->id], $searchMutasi('  CETAK modul  '));
        $this->assertSame([$mNormal->id], $searchMutasi('krt-01'));
        $this->assertSame([$mNormal->id], $searchMutasi('kertas a4'));
        // Kolom satuan / jumlah tidak ikut dicari di mutasi
        $this->assertSame([], $searchMutasi('rim'));
        $this->assertSame([], $searchMutasi('888'));

        // Mutasi: wildcard %, _, dan escape \ diperlakukan literal
        $this->assertSame([$mPercent->id], $searchMutasi('%'));
        $this->assertSame([$mUnderscore->id], $searchMutasi('_'));
        $this->assertSame([$mBackslash->id], $searchMutasi('\\'));
    }

    // ---------- SQL toRawSql(): portable LOWER(...) + ESCAPE ----------

    public function test_search_scopes_generate_portable_lower_and_escape_sql(): void
    {
        $barangSql = strtolower(Barang::query()->filter(['search' => 'Kabel 100%_\\test'])->toRawSql());
        $mutasiSql = strtolower(MutasiStok::query()->filter(['search' => 'Kabel 100%_\\test'])->toRawSql());

        $this->assertStringContainsString('lower(', $barangSql);
        $this->assertStringContainsString('escape', $barangSql);

        $this->assertStringContainsString('lower(', $mutasiSql);
        $this->assertStringContainsString('escape', $mutasiSql);
    }

    // ---------- Panjang pencarian > 100 karakter ----------

    public function test_search_longer_than_100_characters_is_rejected_consistently(): void
    {
        $viewer = User::factory()->viewer()->create();
        $exact100 = str_repeat('a', 100);
        $over100 = str_repeat('a', 101);
        $padded98 = '  '.str_repeat('a', 98).'  ';

        foreach (['barang.index', 'mutasi.index'] as $routeName) {
            $this->actingAs($viewer)
                ->get(route($routeName, ['search' => $exact100]))
                ->assertOk();

            $this->actingAs($viewer)
                ->get(route($routeName, ['search' => $padded98]))
                ->assertOk();

            $this->actingAs($viewer)
                ->get(route($routeName, ['search' => $over100]))
                ->assertRedirect(route($routeName))
                ->assertSessionHasErrors('search');
        }
    }

    // ---------- Gabungan filter + cari + urut + paginasi ----------

    public function test_combined_search_sort_filter_and_pagination_preserve_query_and_header_links_omit_page(): void
    {
        $viewer = User::factory()->viewer()->create();

        // Barang: 12 item cocok 'kertas' agar ada halaman 2
        Barang::factory()->count(12)->create([
            'nama_barang' => 'Kertas Uji',
            'satuan' => 'rim',
        ]);
        Barang::factory()->create(['nama_barang' => 'Spidol Lain', 'satuan' => 'pcs']);

        $barangResponse = $this->actingAs($viewer)
            ->get(route('barang.index', [
                'search' => 'kertas',
                'sort' => 'nama_barang',
                'direction' => 'desc',
                'page' => 2,
            ]))
            ->assertOk();

        // Paginasi ke halaman 1 membawa search/sort/direction
        $barangHtml = $barangResponse->getContent();
        $this->assertStringContainsString('search=kertas', $barangHtml);
        $this->assertStringContainsString('sort=nama_barang', $barangHtml);
        $this->assertStringContainsString('direction=desc', $barangHtml);

        // Tautan header kolom tidak boleh membawa parameter page
        foreach (BarangFilterRequest::SORTABLE_COLUMNS as $col) {
            $this->assertMatchesRegularExpression(
                '/<th[^>]*>\s*<a\s+href="([^"]+)"[^>]*>.*?<\/a>/s',
                $barangHtml
            );
            preg_match_all('/<th[^>]*>\s*<a\s+href="([^"]+)"/s', $barangHtml, $matches);
            foreach ($matches[1] as $href) {
                $this->assertStringNotContainsString('page=', $href);
            }
            unset($col);
        }

        // Mutasi: filter + search + sort + paginasi halaman 2
        $barangTarget = Barang::factory()->create(['kode_barang' => 'TRG-01', 'nama_barang' => 'Tinta Target']);
        $barangOther = Barang::factory()->create(['kode_barang' => 'OTH-01', 'nama_barang' => 'Lainnya']);

        for ($i = 1; $i <= 16; $i++) {
            MutasiStok::factory()->create([
                'id_barang' => $barangTarget->id,
                'jenis_mutasi' => 'Masuk',
                'jumlah' => $i,
                'tanggal' => '2026-11-10',
                'keperluan' => "Rutin Lab {$i}",
            ]);
        }
        MutasiStok::factory()->create([
            'id_barang' => $barangTarget->id,
            'jenis_mutasi' => 'Keluar',
            'jumlah' => 50,
            'tanggal' => '2026-11-10',
            'keperluan' => 'Rutin Lab Keluar',
        ]);
        MutasiStok::factory()->create([
            'id_barang' => $barangOther->id,
            'jenis_mutasi' => 'Masuk',
            'jumlah' => 99,
            'tanggal' => '2026-11-10',
            'keperluan' => 'Rutin Lab Barang Lain',
        ]);

        $mutasiResponse = $this->actingAs($viewer)
            ->get(route('mutasi.index', [
                'id_barang' => $barangTarget->id,
                'jenis_mutasi' => 'Masuk',
                'tanggal_dari' => '2026-11-01',
                'tanggal_sampai' => '2026-11-30',
                'search' => 'rutin',
                'sort' => 'jumlah',
                'direction' => 'asc',
                'page' => 2,
            ]))
            ->assertOk();

        $mutasiPaginator = $mutasiResponse->viewData('mutasi');
        $this->assertSame(16, $mutasiPaginator->total());
        $this->assertSame([16], $mutasiPaginator->getCollection()->pluck('jumlah')->all());

        $mutasiHtml = $mutasiResponse->getContent();
        $this->assertStringContainsString('id_barang='.$barangTarget->id, $mutasiHtml);
        $this->assertStringContainsString('jenis_mutasi=Masuk', $mutasiHtml);
        $this->assertStringContainsString('search=rutin', $mutasiHtml);
        $this->assertStringContainsString('sort=jumlah', $mutasiHtml);
        $this->assertStringContainsString('direction=asc', $mutasiHtml);

        preg_match_all('/<th[^>]*>\s*<a\s+href="([^"]+)"/s', $mutasiHtml, $mutasiHeaderMatches);
        $this->assertCount(count(MutasiStokFilterRequest::SORTABLE_COLUMNS), $mutasiHeaderMatches[1]);
        foreach ($mutasiHeaderMatches[1] as $href) {
            $this->assertStringNotContainsString('page=', $href);
        }
    }

    // ---------- Soft delete tersembunyi & hak akses kolom Aksi ----------

    public function test_soft_deleted_records_never_appear_and_viewer_technician_have_no_action_column(): void
    {
        $activeBarang = Barang::factory()->create(['kode_barang' => 'ACT-01', 'nama_barang' => 'Barang Aktif']);
        $deletedBarang = Barang::factory()->create(['kode_barang' => 'DEL-01', 'nama_barang' => 'Barang Terhapus']);
        $deletedBarang->delete();

        $activeMutasi = MutasiStok::factory()->create(['id_barang' => $activeBarang->id, 'keperluan' => 'Mutasi Aktif']);
        $deletedMutasi = MutasiStok::factory()->create(['id_barang' => $activeBarang->id, 'keperluan' => 'Mutasi Terhapus']);
        $deletedMutasi->delete();

        foreach (['viewer', 'technician'] as $role) {
            $user = User::factory()->{$role}()->create();

            $this->actingAs($user)
                ->get(route('barang.index', ['search' => 'Barang']))
                ->assertOk()
                ->assertSee('Barang Aktif')
                ->assertDontSee('Barang Terhapus')
                ->assertDontSee('col-actions');

            $this->actingAs($user)
                ->get(route('mutasi.index', ['search' => 'Mutasi']))
                ->assertOk()
                ->assertSee('Mutasi Aktif')
                ->assertDontSee('Mutasi Terhapus')
                ->assertDontSee('col-actions');
        }

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('barang.index'))->assertOk()->assertSee('col-actions');
        $this->actingAs($admin)->get(route('mutasi.index'))->assertOk()->assertSee('col-actions');
    }

    // ---------- XSS escaping pada nilai input pencarian ----------

    public function test_search_input_value_escapes_html_and_script_tags(): void
    {
        $viewer = User::factory()->viewer()->create();
        $xss = '"><script>alert(1)</script>';

        foreach (['barang.index', 'mutasi.index'] as $routeName) {
            $this->actingAs($viewer)
                ->get(route($routeName, ['search' => $xss]))
                ->assertOk()
                ->assertDontSee($xss, false)
                ->assertSee('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', false);
        }
    }

    // ---------- Header kolom: arah berikutnya & aria-sort ----------

    public function test_sortable_headers_show_next_direction_and_aria_sort_on_active_column(): void
    {
        $viewer = User::factory()->viewer()->create();
        Barang::factory()->create();
        MutasiStok::factory()->create();

        // Barang default: kode_barang asc -> link kode_barang menuju desc, kolom lain menuju asc
        $barangDefaultHtml = $this->actingAs($viewer)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('bi-caret-up-fill')
            ->assertSee('aria-sort="ascending"', false)
            ->assertDontSee('aria-sort="descending"', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<th[^>]*aria-sort="ascending"[^>]*>\s*<a[^>]*href="[^"]*sort=kode_barang[^"]*direction=desc[^"]*"[^>]*>\s*<span>Kode<\/span>/s',
            $barangDefaultHtml
        );
        $this->assertMatchesRegularExpression(
            '/<th class=""\s*>\s*<a[^>]*href="[^"]*sort=nama_barang[^"]*direction=asc[^"]*"[^>]*>\s*<span>Nama Barang<\/span>/s',
            $barangDefaultHtml
        );

        // Barang dengan nama_barang desc -> aria-sort="descending" pada Nama Barang, tautan berikutnya asc
        $barangDescHtml = $this->actingAs($viewer)
            ->get(route('barang.index', ['sort' => 'nama_barang', 'direction' => 'desc']))
            ->assertOk()
            ->assertSee('bi-caret-down-fill')
            ->assertSee('aria-sort="descending"', false)
            ->assertDontSee('aria-sort="ascending"', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<th[^>]*aria-sort="descending"[^>]*>\s*<a[^>]*href="[^"]*sort=nama_barang[^"]*direction=asc[^"]*"[^>]*>\s*<span>Nama Barang<\/span>/s',
            $barangDescHtml
        );

        // Mutasi default: tanggal desc -> aria-sort="descending" pada Tanggal, tautan berikutnya asc
        $mutasiDefaultHtml = $this->actingAs($viewer)
            ->get(route('mutasi.index'))
            ->assertOk()
            ->assertSee('bi-caret-down-fill')
            ->assertSee('aria-sort="descending"', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<th[^>]*aria-sort="descending"[^>]*>\s*<a[^>]*href="[^"]*sort=tanggal[^"]*direction=asc[^"]*"[^>]*>\s*<span>Tanggal<\/span>/s',
            $mutasiDefaultHtml
        );
        $this->assertMatchesRegularExpression(
            '/<th class="text-right"\s*>\s*<a[^>]*href="[^"]*sort=jumlah[^"]*direction=asc[^"]*"[^>]*>\s*<span>Jumlah<\/span>/s',
            $mutasiDefaultHtml
        );
    }

    // ---------- Tombol hapus pencarian ----------

    public function test_clear_search_button_appears_when_search_is_active_and_preserves_other_filters(): void
    {
        $viewer = User::factory()->viewer()->create();
        $barang = Barang::factory()->create();

        $this->actingAs($viewer)
            ->get(route('barang.index', ['search' => 'kertas', 'sort' => 'nama_barang', 'direction' => 'asc']))
            ->assertOk()
            ->assertSee('title="Hapus pencarian"', false)
            ->assertSee(route('barang.index', ['sort' => 'nama_barang', 'direction' => 'asc']));

        $this->actingAs($viewer)
            ->get(route('mutasi.index', [
                'id_barang' => $barang->id,
                'search' => 'rutin',
                'sort' => 'jumlah',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertSee('title="Hapus pencarian"', false)
            ->assertSee(route('mutasi.index', [
                'id_barang' => $barang->id,
                'sort' => 'jumlah',
                'direction' => 'asc',
            ]));
    }
}
