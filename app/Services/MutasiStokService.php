<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MutasiStokService
{
    public function create(array $data): MutasiStok
    {
        return DB::transaction(function () use ($data) {
            // Kunci baris barang agar dua transaksi bersamaan tidak sama-sama lolos cek stok
            $barang = Barang::lockForUpdate()->findOrFail($data['id_barang']);

            $this->ensureKeluarWithinStock($barang, $data);

            return MutasiStok::create($data);
        });
    }

    public function restore(MutasiStok $mutasi): void
    {
        DB::transaction(function () use ($mutasi) {
            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($mutasi->id_barang);

            if ($barang->trashed()) {
                throw ValidationException::withMessages([
                    'mutasi' => "Barang {$barang->nama_barang} sudah dihapus. Pulihkan barangnya terlebih dahulu.",
                ]);
            }

            $mutasi->restore();

            if ($barang->getSisaStok() < 0) {
                throw ValidationException::withMessages([
                    'mutasi' => "Transaksi tidak dapat dipulihkan karena sisa stok {$barang->nama_barang} akan menjadi negatif.",
                ]);
            }
        });
    }

    public function update(MutasiStok $mutasi, array $data): MutasiStok
    {
        return DB::transaction(function () use ($mutasi, $data) {
            $newBarangId = (int) $data['id_barang'];

            // Kunci barang lama dan baru, diurutkan berdasarkan id agar tidak deadlock
            $barangs = Barang::withTrashed()
                ->whereIn('id', array_unique([$mutasi->id_barang, $newBarangId]))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Sisa stok dihitung tanpa transaksi yang sedang diubah
            $this->ensureKeluarWithinStock($barangs[$newBarangId], $data, $mutasi->id);

            $mutasi->update($data);

            foreach ($barangs as $barang) {
                $this->ensureStockNotNegative($barang);
            }

            return $mutasi;
        });
    }

    public function delete(MutasiStok $mutasi): void
    {
        DB::transaction(function () use ($mutasi) {
            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($mutasi->id_barang);

            $mutasi->delete(); // soft delete

            if ($barang->getSisaStok() < 0) {
                throw ValidationException::withMessages([
                    'mutasi' => "Transaksi tidak dapat dihapus karena sisa stok {$barang->nama_barang} akan menjadi negatif.",
                ]);
            }
        });
    }

    private function ensureKeluarWithinStock(Barang $barang, array $data, ?int $exceptMutasiId = null): void
    {
        if (JenisMutasi::from($data['jenis_mutasi']) !== JenisMutasi::Keluar) {
            return;
        }

        $sisa = $barang->getSisaStok($exceptMutasiId);
        $jumlah = (int) $data['jumlah'];

        if ($jumlah > $sisa) {
            throw ValidationException::withMessages([
                'jumlah' => "Jumlah keluar ({$jumlah}) melebihi sisa stok ({$sisa}) untuk {$barang->nama_barang}.",
            ]);
        }
    }

    private function ensureStockNotNegative(Barang $barang): void
    {
        if ($barang->getSisaStok() < 0) {
            throw ValidationException::withMessages([
                'jumlah' => "Perubahan ini membuat sisa stok {$barang->nama_barang} menjadi negatif.",
            ]);
        }
    }
}
