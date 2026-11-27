<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Models\Barang;
use App\Models\MutasiStok;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class RekapService {
    /**
     * Rekap semua barang aktif. Transaksi yang sudah di-soft delete tidak dihitung,
     * dan barang tanpa transaksi tampil 0.
     */
    /**
     * Rekap semua barang aktif. Transaksi yang sudah di-soft delete tidak dihitung,
     * dan barang tanpa transaksi tampil 0.
     */
    public function getRekap(): Collection {
        return Barang::query()
            ->withSum(
                ['mutasiStok as total_masuk' => fn($query) => $query->where('jenis_mutasi', JenisMutasi::Masuk->value)],
                'jumlah'
            )
            ->withSum(
                ['mutasiStok as total_keluar' => fn($query) => $query->where('jenis_mutasi', JenisMutasi::Keluar->value)],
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

    public function getTotals(Collection $rekap): array {
        return [
            'total_masuk' => (int) $rekap->sum('total_masuk'),
            'total_keluar' => (int) $rekap->sum('total_keluar'),
            'sisa_stok' => (int) $rekap->sum('sisa_stok'),
        ];
    }

    /**
     * BARU: barang dengan sisa stok kurang dari stok minimum.
     */
    public function getLowStock(Collection $rekap): Collection {
        return $rekap->filter(fn(Barang $barang) => $barang->di_bawah_minimum)->values();
    }

    /**
     * BARU: jumlah transaksi Masuk dan Keluar pada bulan berjalan (atau bulan dari $date).
     */
    public function getMonthlyTransactionCounts(?CarbonInterface $date = null): array {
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
}
