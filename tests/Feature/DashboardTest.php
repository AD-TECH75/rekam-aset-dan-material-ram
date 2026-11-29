<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function mutasi(Barang $barang, string $jenis, int $jumlah, string $tanggal = '2026-11-10'): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal,
        ]);
    }

    /** Data contoh: yang berstatus "di bawah minimum" hanya A-LOW, D-EMPTY, dan F-DELTX */
    private function seedLowStockSample(): void
    {
        $a = Barang::factory()->create(['kode_barang' => 'A-LOW', 'stok_minimum' => 10]);
        $this->mutasi($a, 'Masuk', 15);
        $this->mutasi($a, 'Keluar', 10); // sisa 5 < 10

        $b = Barang::factory()->create(['kode_barang' => 'B-EQUAL', 'stok_minimum' => 5]);
        $this->mutasi($b, 'Masuk', 5); // sisa 5 = 5, belum ditandai

        Barang::factory()->create(['kode_barang' => 'C-ZERO', 'stok_minimum' => 0]); // 0 vs 0

        Barang::factory()->create(['kode_barang' => 'D-EMPTY', 'stok_minimum' => 3]); // sisa 0 < 3

        $e = Barang::factory()->create(['kode_barang' => 'E-OK', 'stok_minimum' => 5]);
        $this->mutasi($e, 'Masuk', 20);

        $f = Barang::factory()->create(['kode_barang' => 'F-DELTX', 'stok_minimum' => 5]);
        $this->mutasi($f, 'Masuk', 100)->delete(); // transaksi terhapus tidak dihitung, sisa 0 < 5

        Barang::factory()->create(['kode_barang' => 'G-DEL', 'stok_minimum' => 10])->delete(); // barang terhapus
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_all_roles_can_open_dashboard(): void
    {
        foreach (['admin', 'technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('home'))
                ->assertOk()
                ->assertSee('Jenis Barang')
                ->assertSee('Barang di Bawah Stok Minimum');
        }
    }

    public function test_low_stock_means_below_minimum_only(): void
    {
        $this->seedLowStockSample();

        $service = app(RekapService::class);
        $low = $service->getLowStock($service->getRekap())
            ->pluck('kode_barang')
            ->sort()
            ->values()
            ->all();

        $this->assertSame(['A-LOW', 'D-EMPTY', 'F-DELTX'], $low);
    }

    public function test_dashboard_lists_low_stock_items(): void
    {
        $this->seedLowStockSample();

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertViewHas('jumlahBarang', 6)
            ->assertViewHas('lowStock', fn ($low) => $low->pluck('kode_barang')->sort()->values()->all()
                === ['A-LOW', 'D-EMPTY', 'F-DELTX'])
            ->assertSee('A-LOW');
    }

    public function test_dashboard_shows_success_message_when_no_low_stock(): void
    {
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 5);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertViewHas('lowStock', fn ($low) => $low->isEmpty())
            ->assertSee('Semua barang berada di atas atau sama dengan stok minimum');
    }

    public function test_monthly_transaction_counts_use_current_month_only(): void
    {
        $this->travelTo(Carbon::parse('2026-11-15 10:00:00'));

        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 1, '2026-11-01');
        $this->mutasi($barang, 'Masuk', 1, '2026-11-30');
        $this->mutasi($barang, 'Keluar', 1, '2026-11-10');
        $this->mutasi($barang, 'Masuk', 1, '2026-10-31');   // bulan lalu
        $this->mutasi($barang, 'Keluar', 1, '2026-12-01');  // bulan depan
        $this->mutasi($barang, 'Masuk', 1, '2026-11-15')->delete(); // terhapus

        $expected = ['masuk' => 2, 'keluar' => 1];

        $this->assertSame($expected, app(RekapService::class)->getMonthlyTransactionCounts());

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertViewHas('summary', $expected);
    }

    public function test_dashboard_shows_latest_five_active_transactions(): void
    {
        $barang = Barang::factory()->create();

        foreach (range(1, 6) as $i) {
            MutasiStok::factory()->masuk()->create([
                'id_barang' => $barang->id,
                'tanggal' => sprintf('2026-11-%02d', $i),
                'keperluan' => "tx-{$i}",
            ]);
        }

        MutasiStok::factory()->masuk()->create([
            'id_barang' => $barang->id,
            'tanggal' => '2026-11-20',
            'keperluan' => 'tx-terhapus',
        ])->delete();

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertViewHas('latest', fn ($latest) => $latest->count() === 5
                && $latest->first()->keperluan === 'tx-6'
                && $latest->pluck('keperluan')->doesntContain('tx-1')
                && $latest->pluck('keperluan')->doesntContain('tx-terhapus'));
    }

    public function test_rekap_marks_low_stock_rows_red(): void
    {
        Barang::factory()->create(['stok_minimum' => 10]); // sisa 0

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('rekap.index'))
            ->assertOk()
            ->assertSee('table-danger')
            ->assertSee('Di bawah minimum');
    }

    public function test_rekap_does_not_mark_sufficient_stock(): void
    {
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 5);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('rekap.index'))
            ->assertOk()
            ->assertDontSee('table-danger')
            ->assertDontSee('Di bawah minimum');
    }
}
