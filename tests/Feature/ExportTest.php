<?php

namespace Tests\Feature;

use App\Exports\MutasiStokExport;
use App\Exports\RekapExport;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-28 09:00:00'));
    }

    /** @return list<string> */
    private function exportRoutes(): array
    {
        return ['export.rekap.csv', 'export.rekap.pdf', 'export.riwayat.csv', 'export.riwayat.pdf'];
    }

    private function mutasi(Barang $barang, string $jenis, int $jumlah, string $tanggal, ?string $keperluan = null): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal,
            'keperluan' => $keperluan,
        ]);
    }

    /**
     * A: masuk 20, keluar 15, sisa 5 (minimum 10 -> di bawah minimum)
     * B: masuk 5, sisa 5 (minimum 1 -> aman)
     * Satu transaksi A yang di-soft delete tidak boleh ikut.
     *
     * @return array{0: Barang, 1: Barang}
     */
    private function seedSample(): array
    {
        $a = Barang::factory()->create([
            'kode_barang' => 'A-1',
            'nama_barang' => 'Kertas A4',
            'satuan' => 'rim',
            'stok_minimum' => 10,
        ]);
        $b = Barang::factory()->create([
            'kode_barang' => 'B-1',
            'nama_barang' => 'Tinta Hitam',
            'satuan' => 'botol',
            'stok_minimum' => 1,
        ]);

        $this->mutasi($a, 'Masuk', 20, '2026-11-01', 'Pengadaan awal');
        $this->mutasi($a, 'Keluar', 15, '2026-11-10', 'Praktikum');
        $this->mutasi($b, 'Masuk', 5, '2026-11-20', 'Pembelian');
        $this->mutasi($a, 'Masuk', 99, '2026-11-05', 'Transaksi terhapus')->delete();

        return [$a, $b];
    }

    /** @return list<list<string>> */
    private function parseCsv(string $csv): array
    {
        if (str_starts_with($csv, "\xEF\xBB\xBF")) {
            $csv = substr($csv, 3);
        }

        $lines = array_values(array_filter(
            explode("\n", str_replace("\r\n", "\n", $csv)),
            fn (string $line) => $line !== ''
        ));

        return array_map(fn (string $line) => str_getcsv($line, ';', '"', '\\'), $lines);
    }

    private function rekapCsv(): array
    {
        return $this->parseCsv(Excel::raw(new RekapExport(app(RekapService::class)), ExcelFormat::CSV));
    }

    private function riwayatCsv(array $filters = []): array
    {
        return $this->parseCsv(Excel::raw(new MutasiStokExport($filters), ExcelFormat::CSV));
    }

    // ---------- Hak akses ----------

    public function test_guest_is_redirected_to_login(): void
    {
        foreach ($this->exportRoutes() as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_viewer_cannot_export(): void
    {
        $this->actingAs(User::factory()->viewer()->create());

        foreach ($this->exportRoutes() as $name) {
            $this->get(route($name))->assertForbidden();
        }
    }

    public function test_admin_and_technician_can_download_all_exports(): void
    {
        $this->seedSample();

        foreach (['admin', 'technician'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());

            foreach ($this->exportRoutes() as $name) {
                $this->get(route($name))->assertOk()->assertDownload();
            }
        }
    }

    // ---------- Respons ----------

    public function test_download_filenames_contain_date(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('export.rekap.csv'))->assertDownload('rekap-stok-2026-11-28.csv');
        $this->get(route('export.rekap.pdf'))->assertDownload('rekap-stok-2026-11-28.pdf');
        $this->get(route('export.riwayat.csv'))->assertDownload('riwayat-transaksi-2026-11-28.csv');
        $this->get(route('export.riwayat.pdf'))->assertDownload('riwayat-transaksi-2026-11-28.pdf');
    }

    public function test_pdf_exports_are_real_pdf_files(): void
    {
        $this->seedSample();
        $this->actingAs(User::factory()->technician()->create());

        foreach (['export.rekap.pdf', 'export.riwayat.pdf'] as $name) {
            $response = $this->get(route($name))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    // ---------- Isi CSV ----------

    public function test_rekap_csv_content(): void
    {
        $this->seedSample();

        $csv = Excel::raw(new RekapExport(app(RekapService::class)), ExcelFormat::CSV);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $rows = $this->parseCsv($csv);

        $this->assertCount(3, $rows); // judul + 2 barang
        $this->assertSame(
            ['Kode Barang', 'Nama Barang', 'Satuan', 'Total Masuk', 'Total Keluar', 'Sisa Stok', 'Stok Minimum', 'Status'],
            $rows[0]
        );
        $this->assertSame(['A-1', 'Kertas A4', 'rim', '20', '15', '5', '10', 'Di bawah minimum'], $rows[1]);
        $this->assertSame(['B-1', 'Tinta Hitam', 'botol', '5', '0', '5', '1', 'Aman'], $rows[2]);
    }

    public function test_riwayat_csv_content_is_newest_first_and_skips_deleted(): void
    {
        $this->seedSample();

        $rows = $this->riwayatCsv();

        $this->assertCount(4, $rows); // judul + 3 transaksi aktif
        $this->assertSame(
            ['Tanggal', 'Kode Barang', 'Nama Barang', 'Jenis', 'Jumlah', 'Satuan', 'Keperluan'],
            $rows[0]
        );
        $this->assertSame(['2026-11-20', 'B-1', 'Tinta Hitam', 'Masuk', '5', 'botol', 'Pembelian'], $rows[1]);
        $this->assertSame(['2026-11-10', 'A-1', 'Kertas A4', 'Keluar', '15', 'rim', 'Praktikum'], $rows[2]);
        $this->assertSame(['2026-11-01', 'A-1', 'Kertas A4', 'Masuk', '20', 'rim', 'Pengadaan awal'], $rows[3]);
    }

    public function test_riwayat_csv_respects_filters(): void
    {
        [$a] = $this->seedSample();

        $keperluan = fn (array $filters) => array_column(array_slice($this->riwayatCsv($filters), 1), 6);

        $this->assertSame(['Praktikum', 'Pengadaan awal'], $keperluan(['id_barang' => $a->id]));
        $this->assertSame(['Praktikum'], $keperluan(['jenis_mutasi' => 'Keluar']));
        $this->assertSame(
            ['Praktikum'],
            $keperluan(['tanggal_dari' => '2026-11-05', 'tanggal_sampai' => '2026-11-15'])
        );
    }

    public function test_csv_neutralizes_formula_injection(): void
    {
        $barang = Barang::factory()->create([
            'kode_barang' => 'X-1',
            'nama_barang' => '=HYPERLINK("http://evil.test")',
            'satuan' => 'pcs',
        ]);
        $this->mutasi($barang, 'Masuk', 1, '2026-11-01', '+cmd|calc');

        $expectedName = "'=HYPERLINK(\"http://evil.test\")";

        $this->assertSame($expectedName, $this->rekapCsv()[1][1]);

        $riwayat = $this->riwayatCsv();
        $this->assertSame($expectedName, $riwayat[1][2]);
        $this->assertSame("'+cmd|calc", $riwayat[1][6]);
    }

    // ---------- Filter lewat route ----------

    public function test_riwayat_csv_route_passes_active_filters_to_export(): void
    {
        [$a] = $this->seedSample();
        Excel::fake();

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('export.riwayat.csv', ['id_barang' => $a->id, 'jenis_mutasi' => 'Keluar']))
            ->assertOk();

        Excel::assertDownloaded('riwayat-transaksi-2026-11-28.csv', function (MutasiStokExport $export) {
            return $export->collection()->pluck('keperluan')->all() === ['Praktikum'];
        });
    }

    public function test_invalid_filters_redirect_back_with_errors(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['export.riwayat.csv', 'export.riwayat.pdf'] as $name) {
            $this->get(route($name, ['jenis_mutasi' => 'Lainnya']))
                ->assertRedirect(route('mutasi.index'))
                ->assertSessionHasErrors('jenis_mutasi');
        }
    }

    // ---------- Isi PDF (dirender dari view) ----------

    public function test_rekap_pdf_view_content(): void
    {
        $this->seedSample();
        $this->actingAs(User::factory()->admin()->create(['name' => 'Petugas Lab']));

        $service = app(RekapService::class);
        $rekap = $service->getRekap();

        $html = view('pdf.rekap', [
            'rekap' => $rekap,
            'totals' => $service->getTotals($rekap),
        ])->render();

        $this->assertStringContainsString('Kertas A4', $html);
        $this->assertStringContainsString('Tinta Hitam', $html);
        $this->assertStringContainsString('Petugas Lab', $html);
        $this->assertStringContainsString('Di bawah minimum', $html);
        $this->assertStringContainsString('<td class="right">25</td>', $html); // total masuk
        $this->assertStringContainsString('<td class="right">15</td>', $html); // total keluar
        $this->assertStringContainsString('<td class="right">10</td>', $html); // total sisa
    }

    public function test_mutasi_pdf_view_content(): void
    {
        $this->seedSample();
        $this->actingAs(User::factory()->admin()->create());

        $html = view('pdf.mutasi', [
            'mutasi' => (new MutasiStokExport(['jenis_mutasi' => 'Keluar']))->collection(),
            'filterLines' => ['Jenis: Keluar'],
        ])->render();

        $this->assertStringContainsString('Praktikum', $html);
        $this->assertStringContainsString('Jenis: Keluar', $html);
        $this->assertStringNotContainsString('Pengadaan awal', $html);
        $this->assertStringNotContainsString('Transaksi terhapus', $html);

        $empty = view('pdf.mutasi', [
            'mutasi' => collect(),
            'filterLines' => ['Semua transaksi'],
        ])->render();

        $this->assertStringContainsString('Tidak ada transaksi pada filter ini', $empty);
    }

    // ---------- Tombol di halaman ----------

    public function test_export_buttons_are_hidden_for_viewer(): void
    {
        $this->actingAs(User::factory()->viewer()->create());

        $this->get(route('rekap.index'))
            ->assertOk()
            ->assertDontSee(route('export.rekap.csv'))
            ->assertDontSee(route('export.rekap.pdf'));

        $this->get(route('mutasi.index'))
            ->assertOk()
            ->assertDontSee(route('export.riwayat.csv'))
            ->assertDontSee(route('export.riwayat.pdf'));
    }

    public function test_export_buttons_are_visible_for_admin_and_technician(): void
    {
        foreach (['admin', 'technician'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());

            $this->get(route('rekap.index'))
                ->assertOk()
                ->assertSee(route('export.rekap.csv'))
                ->assertSee(route('export.rekap.pdf'));

            $this->get(route('mutasi.index'))
                ->assertOk()
                ->assertSee(route('export.riwayat.csv'))
                ->assertSee(route('export.riwayat.pdf'));
        }
    }

    public function test_riwayat_export_buttons_carry_active_filter(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->get(route('mutasi.index', ['jenis_mutasi' => 'Keluar']))
            ->assertOk()
            ->assertSee(route('export.riwayat.csv', ['jenis_mutasi' => 'Keluar']))
            ->assertSee(route('export.riwayat.pdf', ['jenis_mutasi' => 'Keluar']));
    }
}
