<?php

namespace App\Observers;

use App\Enums\ActivityAction;
use App\Models\Barang;
use App\Services\ActivityLogger;
use Illuminate\Support\Arr;

class BarangObserver
{
    public function __construct(private ActivityLogger $logger) {}

    public static function labelFor(Barang $barang): string
    {
        return "{$barang->kode_barang} - {$barang->nama_barang}";
    }

    public function created(Barang $barang): void
    {
        $changes = [];

        foreach (['kode_barang', 'nama_barang', 'satuan', 'stok_minimum'] as $column) {
            $value = $barang->getAttribute($column);
            if ($value === null) {
                continue;
            }

            $changes[$column] = [
                'old' => null,
                'new' => $column === 'stok_minimum' ? (int) $value : $value,
            ];
        }

        $this->logger->log(
            action: ActivityAction::Created,
            subjectType: 'barang',
            subjectId: $barang->id,
            subjectLabel: self::labelFor($barang),
            changes: $changes ?: null,
        );
    }

    public function updated(Barang $barang): void
    {
        if ($barang->wasChanged('deleted_at')) {
            return;
        }

        $dirty = Arr::except($barang->getChanges(), ActivityLogger::IGNORED_COLUMNS);
        if ($dirty === []) {
            return;
        }

        $changes = [];

        foreach ($dirty as $column => $newValue) {
            $oldValue = $barang->getRawOriginal($column);

            if ($column === 'stok_minimum') {
                $oldValue = $oldValue !== null ? (int) $oldValue : null;
                $newValue = $newValue !== null ? (int) $newValue : null;
            }

            if ($oldValue === $newValue) {
                continue;
            }

            $changes[$column] = [
                'old' => $oldValue,
                'new' => $newValue,
            ];
        }

        if ($changes === []) {
            return;
        }

        $this->logger->log(
            action: ActivityAction::Updated,
            subjectType: 'barang',
            subjectId: $barang->id,
            subjectLabel: self::labelFor($barang),
            changes: $changes,
        );
    }

    public function deleted(Barang $barang): void
    {
        $this->logger->log(
            action: ActivityAction::Deleted,
            subjectType: 'barang',
            subjectId: $barang->id,
            subjectLabel: self::labelFor($barang),
        );
    }

    public function restored(Barang $barang): void
    {
        $this->logger->log(
            action: ActivityAction::Restored,
            subjectType: 'barang',
            subjectId: $barang->id,
            subjectLabel: self::labelFor($barang),
        );
    }
}
