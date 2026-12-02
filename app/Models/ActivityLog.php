<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const SUBJECT_LABELS = [
        'barang' => 'Barang',
        'mutasi_stok' => 'Transaksi',
        'user' => 'Pengguna',
        'auth' => 'Autentikasi',
        'export' => 'Ekspor',
    ];

    public const COLUMN_LABELS = [
        'kode_barang' => 'Kode barang',
        'nama_barang' => 'Nama barang',
        'satuan' => 'Satuan',
        'stok_minimum' => 'Stok minimum',
        'id_barang' => 'Barang',
        'jenis_mutasi' => 'Jenis',
        'jumlah' => 'Jumlah',
        'tanggal' => 'Tanggal',
        'keperluan' => 'Keperluan',
        'name' => 'Nama',
        'email' => 'Email',
        'role' => 'Peran',
        'password' => 'Kata sandi',
        'avatar_url' => 'Tautan foto',
        'tanggal_dari' => 'Dari tanggal',
        'tanggal_sampai' => 'Sampai tanggal',
        'search' => 'Pencarian',
        'sort' => 'Urutkan',
        'direction' => 'Arah',
    ];

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'changes',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dihapus.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat diubah.');
        }

        return parent::save($options);
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat diubah.');
    }

    public function delete(): ?bool
    {
        throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dihapus.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dihapus.');
    }

    public function newEloquentBuilder($query): Builder
    {
        return new class($query) extends Builder
        {
            public function update(array $values): int
            {
                throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat diubah.');
            }

            public function delete(): int
            {
                throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dihapus.');
            }

            public function forceDelete(): int
            {
                throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dihapus.');
            }

            public function truncate(): void
            {
                throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dikosongkan.');
            }
        };
    }

    public static function subjectLabel(string $subjectType): string
    {
        return self::SUBJECT_LABELS[$subjectType] ?? $subjectType;
    }

    public static function columnLabel(string $column): string
    {
        return self::COLUMN_LABELS[$column] ?? $column;
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['user_id'] ?? null, fn (Builder $q, $value) => $q->where('user_id', (int) $value))
            ->when($filters['action'] ?? null, fn (Builder $q, $value) => $q->where('action', $value))
            ->when($filters['subject_type'] ?? null, fn (Builder $q, $value) => $q->where('subject_type', $value))
            ->when($filters['tanggal_dari'] ?? null, function (Builder $q, string $value): void {
                $q->where('created_at', '>=', Carbon::createFromFormat('Y-m-d', $value)->startOfDay());
            })
            ->when($filters['tanggal_sampai'] ?? null, function (Builder $q, string $value): void {
                $q->where('created_at', '<', Carbon::createFromFormat('Y-m-d', $value)->addDay()->startOfDay());
            });
    }

    /**
     * Format daftar perubahan untuk tampilan antarmuka secara aman.
     *
     * @return list<string>
     */
    public function formattedChanges(): array
    {
        $changes = $this->getAttribute('changes');

        if (! is_array($changes) || $changes === []) {
            return [];
        }

        $lines = [];
        $isCreationOrExport = in_array($this->action, [ActivityAction::Created, ActivityAction::Exported], true);

        foreach ($changes as $column => $diff) {
            $label = self::columnLabel((string) $column);

            if (! is_array($diff)) {
                $lines[] = "{$label}: ".$this->formatChangeValue((string) $column, $diff);

                continue;
            }

            $old = $diff['old'] ?? null;
            $new = $diff['new'] ?? null;

            if ($column === 'password') {
                $lines[] = "{$label}: ".($new ?? '(diubah)');

                continue;
            }

            if ($isCreationOrExport && $old === null) {
                $lines[] = "{$label}: ".$this->formatChangeValue((string) $column, $new);

                continue;
            }

            $oldText = $this->formatChangeValue((string) $column, $old);
            $newText = $this->formatChangeValue((string) $column, $new);
            $lines[] = "{$label}: {$oldText} -> {$newText}";
        }

        return $lines;
    }

    private function formatChangeValue(string $column, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (in_array($column, ['tanggal', 'tanggal_dari', 'tanggal_sampai'], true)) {
            try {
                return Carbon::parse((string) $value)->format('d/m/Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '-';
        }

        return (string) $value;
    }
}
