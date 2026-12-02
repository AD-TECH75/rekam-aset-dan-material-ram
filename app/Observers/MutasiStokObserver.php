<?php

namespace App\Observers;

use App\Enums\ActivityAction;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Services\ActivityLogger;
use BackedEnum;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class MutasiStokObserver
{
    public function __construct(private ActivityLogger $logger) {}

    public static function labelFor(MutasiStok $mutasi, ?Barang $barang = null): string
    {
        $barang ??= $mutasi->relationLoaded('barang')
            ? $mutasi->barang
            : Barang::withTrashed()->find($mutasi->id_barang);

        $jenis = $mutasi->jenis_mutasi instanceof BackedEnum
            ? $mutasi->jenis_mutasi->value
            : (string) $mutasi->jenis_mutasi;
        $satuan = $barang?->satuan ?? 'unit';
        $namaBarang = $barang?->nama_barang ?? "Barang #{$mutasi->id_barang}";

        return "{$jenis} {$mutasi->jumlah} {$satuan} {$namaBarang}";
    }

    public function created(MutasiStok $mutasi): void
    {
        $barang = Barang::withTrashed()->find($mutasi->id_barang);

        $changes = [
            'id_barang' => [
                'old' => null,
                'new' => $this->barangLabel($barang, $mutasi->id_barang),
            ],
            'jenis_mutasi' => [
                'old' => null,
                'new' => $this->normalizeEnum($mutasi->jenis_mutasi),
            ],
            'jumlah' => [
                'old' => null,
                'new' => (int) $mutasi->jumlah,
            ],
            'tanggal' => [
                'old' => null,
                'new' => $this->normalizeDate($mutasi->tanggal),
            ],
        ];

        if ($mutasi->keperluan !== null && $mutasi->keperluan !== '') {
            $changes['keperluan'] = [
                'old' => null,
                'new' => $mutasi->keperluan,
            ];
        }

        $this->logger->log(
            action: ActivityAction::Created,
            subjectType: 'mutasi_stok',
            subjectId: $mutasi->id,
            subjectLabel: self::labelFor($mutasi, $barang),
            changes: $changes,
        );
    }

    public function updated(MutasiStok $mutasi): void
    {
        if ($mutasi->wasChanged('deleted_at')) {
            return;
        }

        $dirty = Arr::except($mutasi->getChanges(), ActivityLogger::IGNORED_COLUMNS);
        if ($dirty === []) {
            return;
        }

        $barangs = collect();
        if (array_key_exists('id_barang', $dirty)) {
            $ids = array_filter([
                $mutasi->getRawOriginal('id_barang'),
                $mutasi->id_barang,
            ]);
            $barangs = Barang::withTrashed()->whereIn('id', $ids)->get()->keyBy('id');
        }

        $changes = [];

        foreach ($dirty as $column => $newValue) {
            $oldValue = $mutasi->getRawOriginal($column);

            if ($column === 'id_barang') {
                $oldFormatted = $this->barangLabel($barangs->get($oldValue), $oldValue);
                $newFormatted = $this->barangLabel($barangs->get($newValue), $newValue);
            } elseif ($column === 'tanggal') {
                $oldFormatted = $this->normalizeDate($oldValue);
                $newFormatted = $this->normalizeDate($newValue);
            } elseif ($column === 'jenis_mutasi') {
                $oldFormatted = $this->normalizeEnum($oldValue);
                $newFormatted = $this->normalizeEnum($newValue);
            } elseif ($column === 'jumlah') {
                $oldFormatted = $oldValue !== null ? (int) $oldValue : null;
                $newFormatted = $newValue !== null ? (int) $newValue : null;
            } else {
                $oldFormatted = $oldValue;
                $newFormatted = $newValue;
            }

            if ($oldFormatted === $newFormatted) {
                continue;
            }

            $changes[$column] = [
                'old' => $oldFormatted,
                'new' => $newFormatted,
            ];
        }

        if ($changes === []) {
            return;
        }

        $barang = array_key_exists('id_barang', $dirty)
            ? $barangs->get($mutasi->id_barang)
            : null;

        $this->logger->log(
            action: ActivityAction::Updated,
            subjectType: 'mutasi_stok',
            subjectId: $mutasi->id,
            subjectLabel: self::labelFor($mutasi, $barang),
            changes: $changes,
        );
    }

    public function deleted(MutasiStok $mutasi): void
    {
        $this->logger->log(
            action: ActivityAction::Deleted,
            subjectType: 'mutasi_stok',
            subjectId: $mutasi->id,
            subjectLabel: self::labelFor($mutasi),
        );
    }

    public function restored(MutasiStok $mutasi): void
    {
        $this->logger->log(
            action: ActivityAction::Restored,
            subjectType: 'mutasi_stok',
            subjectId: $mutasi->id,
            subjectLabel: self::labelFor($mutasi),
        );
    }

    private function barangLabel(?Barang $barang, mixed $fallbackId): ?string
    {
        if ($barang) {
            return BarangObserver::labelFor($barang);
        }

        return $fallbackId !== null ? "#{$fallbackId}" : null;
    }

    private function normalizeEnum(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d');
    }
}
