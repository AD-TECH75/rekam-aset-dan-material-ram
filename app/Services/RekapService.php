<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Models\Barang;
use Illuminate\Database\Eloquent\Collection;

class RekapService
{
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

                $barang->setAttribute('total_masuk', $masuk);
                $barang->setAttribute('total_keluar', $keluar);
                $barang->setAttribute('sisa_stok', $masuk - $keluar);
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
}
