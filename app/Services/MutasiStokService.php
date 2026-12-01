<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MutasiStokService
{
    public function __construct(private ?LowStockNotifier $lowStockNotifier = null) {}

    public function create(array $data): MutasiStok
    {
        $crossed = [];

        $mutasi = DB::transaction(function () use ($data, &$crossed) {
            // Kunci baris barang agar dua transaksi bersamaan tidak sama-sama lolos cek stok
            $barang = Barang::lockForUpdate()->findOrFail($data['id_barang']);
            $before = $barang->getSisaStok();

            $this->ensureKeluarWithinStock($barang, $data);

            $mutasi = MutasiStok::create($data);

            $crossed = $this->collectCrossed([
                ['barang' => $barang, 'before' => $before, 'after' => $barang->getSisaStok()],
            ]);

            return $mutasi;
        });

        $this->notifyLowStock($crossed);

        return $mutasi;
    }

    public function restore(MutasiStok $mutasi): void
    {
        $crossed = [];

        DB::transaction(function () use ($mutasi, &$crossed) {
            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($mutasi->id_barang);

            if ($barang->trashed()) {
                throw ValidationException::withMessages([
                    'mutasi' => "Barang {$barang->nama_barang} sudah dihapus. Pulihkan barangnya terlebih dahulu.",
                ]);
            }

            $before = $barang->getSisaStok();

            $mutasi->restore();

            $after = $barang->getSisaStok();

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'mutasi' => "Transaksi tidak dapat dipulihkan karena sisa stok {$barang->nama_barang} akan menjadi negatif.",
                ]);
            }

            $crossed = $this->collectCrossed([
                ['barang' => $barang, 'before' => $before, 'after' => $after],
            ]);
        });

        $this->notifyLowStock($crossed);
    }

    public function update(MutasiStok $mutasi, array $data): MutasiStok
    {
        $crossed = [];

        $updated = DB::transaction(function () use ($mutasi, $data, &$crossed) {
            $newBarangId = (int) $data['id_barang'];

            // Kunci barang lama dan baru, diurutkan berdasarkan id agar tidak deadlock
            $barangs = Barang::withTrashed()
                ->whereIn('id', array_unique([$mutasi->id_barang, $newBarangId]))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $beforeById = [];
            foreach ($barangs as $id => $barang) {
                $beforeById[$id] = $barang->getSisaStok();
            }

            // Sisa stok dihitung tanpa transaksi yang sedang diubah
            $this->ensureKeluarWithinStock($barangs[$newBarangId], $data, $mutasi->id);

            $mutasi->update($data);

            $snapshots = [];
            foreach ($barangs as $id => $barang) {
                $this->ensureStockNotNegative($barang);
                $snapshots[] = [
                    'barang' => $barang,
                    'before' => $beforeById[$id],
                    'after' => $barang->getSisaStok(),
                ];
            }

            $crossed = $this->collectCrossed($snapshots);

            return $mutasi;
        });

        $this->notifyLowStock($crossed);

        return $updated;
    }

    public function delete(MutasiStok $mutasi): void
    {
        $crossed = [];

        DB::transaction(function () use ($mutasi, &$crossed) {
            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($mutasi->id_barang);
            $before = $barang->getSisaStok();

            $mutasi->delete(); // soft delete

            $after = $barang->getSisaStok();

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'mutasi' => "Transaksi tidak dapat dihapus karena sisa stok {$barang->nama_barang} akan menjadi negatif.",
                ]);
            }

            $crossed = $this->collectCrossed([
                ['barang' => $barang, 'before' => $before, 'after' => $after],
            ]);
        });

        $this->notifyLowStock($crossed);
    }

    /**
     * Kumpulkan barang yang melintas dari >= stok_minimum menjadi < stok_minimum.
     *
     * @param  array<int, array{barang: Barang, before: int, after: int}>  $snapshots
     * @return array<int, array{barang: Barang, sisa: int}>
     */
    private function collectCrossed(array $snapshots): array
    {
        $crossed = [];

        foreach ($snapshots as $snapshot) {
            $barang = $snapshot['barang'];
            $before = $snapshot['before'];
            $after = $snapshot['after'];

            if ($barang->stok_minimum > 0 && $before >= $barang->stok_minimum && $after < $barang->stok_minimum) {
                $crossed[] = [
                    'barang' => $barang,
                    'sisa' => $after,
                ];
            }
        }

        return $crossed;
    }

    /**
     * @param  array<int, array{barang: Barang, sisa: int}>  $crossed
     */
    private function notifyLowStock(array $crossed): void
    {
        if ($crossed === []) {
            return;
        }

        ($this->lowStockNotifier ??= app(LowStockNotifier::class))->notify($crossed);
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
