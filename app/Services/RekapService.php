<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Models\Barang;
use App\Models\MutasiStok;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class RekapService
{
    /**
     * Rekap semua barang aktif. Transaksi yang sudah di-soft delete tidak dihitung,
     * dan barang tanpa transaksi tampil 0.
     */
    /**
     * Rekap semua barang aktif. Transaksi yang sudah di-soft delete tidak dihitung,
     * dan barang tanpa transaksi tampil 0.
     */
    public function getRekap(): Collection
    {
        return Barang::query()
            ->withSum(
                ['mutasiStok as total_masuk' => fn ($query) => $query->where('jenis_mutasi', JenisMutasi::Masuk->value)],
                'jumlah'
            )
            ->withSum(
                ['mutasiStok as total_keluar' => fn ($query) => $query->where('jenis_mutasi', JenisMutasi::Keluar->value)],
                'jumlah'
            )
            ->orderBy('kode_barang')
            ->get()
            ->each(function (Barang $barang) {
                $masuk = (int) $barang->total_masuk;
                $keluar = (int) $barang->total_keluar;
                $sisa = $masuk - $keluar;

                $barang->setAttribute('total_masuk', $masuk);
                $barang->setAttribute('total_keluar', $keluar);
                $barang->setAttribute('sisa_stok', $sisa);
                $barang->setAttribute('di_bawah_minimum', $sisa < $barang->stok_minimum); // BARU
            });
    }

    public function getTotals(Collection $rekap): array
    {
        return [
            'total_masuk' => (int) $rekap->sum('total_masuk'),
            'total_keluar' => (int) $rekap->sum('total_keluar'),
            'sisa_stok' => (int) $rekap->sum('sisa_stok'),
        ];
    }

    /**
     * BARU: barang dengan sisa stok kurang dari stok minimum.
     */
    public function getLowStock(Collection $rekap): Collection
    {
        return $rekap->filter(fn (Barang $barang) => $barang->di_bawah_minimum)->values();
    }

    /**
     * BARU: jumlah transaksi Masuk dan Keluar pada bulan berjalan (atau bulan dari $date).
     */
    public function getMonthlyTransactionCounts(?CarbonInterface $date = null): array
    {
        $date ??= now();

        $counts = MutasiStok::query()
            ->whereDate('tanggal', '>=', $date->copy()->startOfMonth()->toDateString())
            ->whereDate('tanggal', '<=', $date->copy()->endOfMonth()->toDateString())
            ->selectRaw('jenis_mutasi, COUNT(*) AS total')
            ->groupBy('jenis_mutasi')
            ->pluck('total', 'jenis_mutasi');

        return [
            'masuk' => (int) ($counts[JenisMutasi::Masuk->value] ?? 0),
            'keluar' => (int) ($counts[JenisMutasi::Keluar->value] ?? 0),
        ];
    }

    /**
     * Tren jumlah unit Masuk dan Keluar per bulan.
     * Bulan terakhir adalah bulan dari $until (default: bulan berjalan).
     */
    public function getMonthlyTrend(int $months = 12, ?int $barangId = null, ?CarbonInterface $until = null): array
    {
        $end = ($until ?? now())->copy()->startOfMonth();
        $start = $end->copy()->subMonths($months - 1);

        $buckets = [];
        for ($cursor = $start->copy(); $cursor <= $end; $cursor->addMonth()) {
            $buckets[$cursor->format('Y-m')] = [
                'label' => $cursor->translatedFormat('M Y'),
                'masuk' => 0,
                'keluar' => 0,
            ];
        }

        // Dikelompokkan per hari lalu dijumlah per bulan di PHP, agar berjalan di PostgreSQL maupun SQLite
        $rows = MutasiStok::query() // otomatis hanya transaksi yang belum soft delete
            ->when($barangId, fn ($query, $id) => $query->where('id_barang', $id))
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->copy()->endOfMonth()->toDateString())
            ->selectRaw('tanggal, jenis_mutasi, SUM(jumlah) AS total')
            ->groupBy('tanggal', 'jenis_mutasi')
            ->get();

        foreach ($rows as $row) {
            $key = $row->tanggal->format('Y-m');
            $field = $row->jenis_mutasi === JenisMutasi::Masuk ? 'masuk' : 'keluar';

            $buckets[$key][$field] += (int) $row->total;
        }

        return [
            'months' => array_keys($buckets),
            'labels' => array_column($buckets, 'label'),
            'masuk' => array_column($buckets, 'masuk'),
            'keluar' => array_column($buckets, 'keluar'),
        ];
    }
}
