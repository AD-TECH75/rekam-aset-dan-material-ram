<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapTest extends TestCase
{
    use RefreshDatabase;

    private RekapService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(RekapService::class);
    }

    private function mutasi(Barang $barang, string $jenis, int $jumlah): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
        ]);
    }

    private function seedSample(): void
    {
        $a = Barang::factory()->create(['kode_barang' => 'A-1']);
        $b = Barang::factory()->create(['kode_barang' => 'B-1']);
        Barang::factory()->create(['kode_barang' => 'C-1']); // tanpa transaksi

        $this->mutasi($a, 'Masuk', 20);
        $this->mutasi($a, 'Keluar', 5);
        $this->mutasi($a, 'Masuk', 100)->delete();
        $this->mutasi($a, 'Keluar', 50)->delete();
        $this->mutasi($b, 'Masuk', 7);
    }

    public function test_barang_without_transactions_shows_zero(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-001']);

        $row = $this->service->getRekap()->first();

        $this->assertSame(0, $row->total_masuk);
        $this->assertSame(0, $row->total_keluar);
        $this->assertSame(0, $row->sisa_stok);
    }

    public function test_totals_per_barang_ignore_soft_deleted_transactions(): void
    {
        $this->seedSample();

        $rekap = $this->service->getRekap()->keyBy('kode_barang');

        $this->assertSame([20, 5, 15], [$rekap['A-1']->total_masuk, $rekap['A-1']->total_keluar, $rekap['A-1']->sisa_stok]);
        $this->assertSame([7, 0, 7], [$rekap['B-1']->total_masuk, $rekap['B-1']->total_keluar, $rekap['B-1']->sisa_stok]);
        $this->assertSame([0, 0, 0], [$rekap['C-1']->total_masuk, $rekap['C-1']->total_keluar, $rekap['C-1']->sisa_stok]);
    }

    public function test_soft_deleted_barang_is_excluded(): void
    {
        Barang::factory()->create(['kode_barang' => 'A-1'])->delete();
        Barang::factory()->create(['kode_barang' => 'B-1']);

        $rekap = $this->service->getRekap();

        $this->assertCount(1, $rekap);
        $this->assertSame('B-1', $rekap->first()->kode_barang);
    }

    public function test_grand_totals_are_correct(): void
    {
        $this->seedSample();

        $totals = $this->service->getTotals($this->service->getRekap());

        $this->assertSame(
            ['total_masuk' => 27, 'total_keluar' => 5, 'sisa_stok' => 22],
            $totals
        );
    }

    public function test_rekap_matches_get_sisa_stok(): void
    {
        $this->seedSample();

        foreach ($this->service->getRekap() as $row) {
            $this->assertSame($row->getSisaStok(), $row->sisa_stok);
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('rekap.index'))->assertRedirect(route('login'));
    }

    public function test_all_roles_can_view_rekap_page(): void
    {
        $this->seedSample();

        foreach (['admin', 'technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('rekap.index'))
                ->assertOk()
                ->assertViewHas('rekap', fn ($rekap) => $rekap->count() === 3)
                ->assertViewHas('totals', fn ($totals) => $totals['sisa_stok'] === 22);
        }
    }

    public function test_rekap_reflects_edit_and_delete_of_transactions(): void
    {
        $admin = User::factory()->admin()->create();
        $barang = Barang::factory()->create();
        $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 4);

        $sisa = fn () => $this->service->getRekap()->first()->sisa_stok;

        $this->assertSame(6, $sisa());

        $this->actingAs($admin)
            ->put(route('mutasi.update', $keluar), [
                'id_barang' => $barang->id,
                'jenis_mutasi' => 'Keluar',
                'jumlah' => 6,
                'tanggal' => '2026-11-24',
                'keperluan' => 'Koreksi',
            ])
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(4, $sisa());

        $this->actingAs($admin)
            ->delete(route('mutasi.destroy', $keluar))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(10, $sisa());
    }
}
