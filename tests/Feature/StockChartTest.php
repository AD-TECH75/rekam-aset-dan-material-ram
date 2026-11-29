<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StockChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-15 10:00:00'));
    }

    private function mutasi(Barang $barang, string $jenis, int $jumlah, string $tanggal): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal,
        ]);
    }

    /** @return array{0: Barang, 1: Barang} */
    private function seedTrend(): array
    {
        $a = Barang::factory()->create(['nama_barang' => 'Kertas A4', 'satuan' => 'rim']);
        $b = Barang::factory()->create();

        $this->mutasi($a, 'Masuk', 10, '2026-11-01');
        $this->mutasi($a, 'Masuk', 5, '2026-11-30');
        $this->mutasi($a, 'Keluar', 3, '2026-11-10');
        $this->mutasi($b, 'Masuk', 7, '2026-10-15');
        $this->mutasi($b, 'Keluar', 2, '2026-10-20');

        // di luar rentang 12 bulan (Des 2025 - Nov 2026)
        $this->mutasi($a, 'Masuk', 99, '2025-11-30');
        $this->mutasi($a, 'Masuk', 99, '2026-12-01');

        // sudah di-soft delete
        $this->mutasi($a, 'Masuk', 50, '2026-11-15')->delete();

        return [$a, $b];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('chart.index'))->assertRedirect(route('login'));
    }

    public function test_all_roles_can_open_chart_page(): void
    {
        $this->seedTrend();

        foreach (['admin', 'technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('chart.index'))
                ->assertOk()
                ->assertSee('Tren Barang Masuk dan Keluar per Bulan');
        }
    }

    public function test_default_trend_covers_last_twelve_months(): void
    {
        $trend = app(RekapService::class)->getMonthlyTrend();

        $this->assertCount(12, $trend['months']);
        $this->assertCount(12, $trend['labels']);
        $this->assertSame('2025-12', $trend['months'][0]);
        $this->assertSame('2026-11', $trend['months'][11]);
    }

    public function test_trend_sums_per_month_and_ignores_out_of_range_and_deleted(): void
    {
        $this->seedTrend();

        $trend = app(RekapService::class)->getMonthlyTrend();
        $index = array_flip($trend['months']);

        $this->assertSame(15, $trend['masuk'][$index['2026-11']]);
        $this->assertSame(3, $trend['keluar'][$index['2026-11']]);
        $this->assertSame(7, $trend['masuk'][$index['2026-10']]);
        $this->assertSame(2, $trend['keluar'][$index['2026-10']]);
        $this->assertSame(0, $trend['masuk'][$index['2026-09']]);
        $this->assertSame(0, $trend['keluar'][$index['2026-09']]);

        $this->assertSame(22, array_sum($trend['masuk']));
        $this->assertSame(5, array_sum($trend['keluar']));
    }

    public function test_six_month_period(): void
    {
        $this->seedTrend();

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('chart.index', ['bulan' => 6]))
            ->assertOk()
            ->assertViewHas('trend', fn ($trend) => count($trend['months']) === 6
                && $trend['months'][0] === '2026-06'
                && $trend['months'][5] === '2026-11');
    }

    public function test_filter_by_barang(): void
    {
        [$a, $b] = $this->seedTrend();
        $service = app(RekapService::class);

        $trendA = $service->getMonthlyTrend(12, $a->id);
        $trendB = $service->getMonthlyTrend(12, $b->id);

        $this->assertSame([15, 3], [array_sum($trendA['masuk']), array_sum($trendA['keluar'])]);
        $this->assertSame([7, 2], [array_sum($trendB['masuk']), array_sum($trendB['keluar'])]);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('chart.index', ['id_barang' => $a->id]))
            ->assertOk()
            ->assertViewHas('trend', fn ($trend) => array_sum($trend['masuk']) === 15)
            ->assertViewHas('yAxisTitle', 'Jumlah (rim)');
    }

    public function test_empty_trend_is_all_zero(): void
    {
        $trend = app(RekapService::class)->getMonthlyTrend();

        $this->assertCount(12, $trend['months']);
        $this->assertSame(0, array_sum($trend['masuk']));
        $this->assertSame(0, array_sum($trend['keluar']));
    }

    public function test_trend_handles_month_end_and_year_boundary(): void
    {
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 4, '2027-02-28');
        $this->mutasi($barang, 'Keluar', 1, '2027-03-31');
        $this->mutasi($barang, 'Masuk', 9, '2026-12-31'); // di luar 3 bulan terakhir

        $trend = app(RekapService::class)->getMonthlyTrend(3, null, Carbon::parse('2027-03-31'));

        $this->assertSame(['2027-01', '2027-02', '2027-03'], $trend['months']);
        $this->assertSame([0, 4, 0], $trend['masuk']);
        $this->assertSame([0, 0, 1], $trend['keluar']);
    }

    public function test_invalid_filters_redirect_back_with_errors(): void
    {
        $viewer = User::factory()->viewer()->create();

        $cases = [
            ['id_barang', ['id_barang' => 99999]],
            ['id_barang', ['id_barang' => 'abc']],
            ['bulan', ['bulan' => 3]],
            ['bulan', ['bulan' => 'abc']],
        ];

        foreach ($cases as [$field, $query]) {
            $this->actingAs($viewer)
                ->get(route('chart.index', $query))
                ->assertRedirect(route('chart.index'))
                ->assertSessionHasErrors($field);
        }
    }

    public function test_page_renders_chart_when_there_is_data(): void
    {
        $this->seedTrend();

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('chart.index'))
            ->assertOk()
            ->assertSee('stockTrendChart')
            ->assertSee('chart.umd.min.js')
            ->assertSee('Kertas A4');
    }

    public function test_page_shows_message_instead_of_chart_when_empty(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('chart.index'))
            ->assertOk()
            ->assertSee('Belum ada transaksi pada periode ini')
            ->assertDontSee('stockTrendChart')
            ->assertDontSee('chart.umd.min.js');
    }
}
