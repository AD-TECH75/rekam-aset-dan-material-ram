<?php

namespace App\Models;

use App\Enums\JenisMutasi;
use App\Models\Concerns\HasLikeSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MutasiStok extends Model
{
    use HasFactory, HasLikeSearch, SoftDeletes;

    protected $table = 'mutasi_stok';

    protected $fillable = [
        'id_barang',
        'jenis_mutasi',
        'jumlah',
        'tanggal',
        'keperluan',
    ];

    protected function casts(): array
    {
        return [
            'jenis_mutasi' => JenisMutasi::class,
            'jumlah' => 'integer',
            'tanggal' => 'date',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $rawSearch = $filters['search'] ?? '';
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        return $query
            ->when($filters['id_barang'] ?? null, fn (Builder $q, $value) => $q->where('id_barang', $value))
            ->when($filters['jenis_mutasi'] ?? null, fn (Builder $q, $value) => $q->where('jenis_mutasi', $value))
            ->when($filters['tanggal_dari'] ?? null, fn (Builder $q, $value) => $q->whereDate('tanggal', '>=', $value))
            ->when($filters['tanggal_sampai'] ?? null, fn (Builder $q, $value) => $q->whereDate('tanggal', '<=', $value))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $pattern = $this->makeLikePattern($search);

                $q->where(function (Builder $sub) use ($pattern): void {
                    $this->whereLikeColumn($sub, 'keperluan', $pattern, 'and');
                    $sub->orWhereHas('barang', function (Builder $barangQuery) use ($pattern): void {
                        $barangQuery->withTrashed()->where(function (Builder $bq) use ($pattern): void {
                            $this->whereLikeColumn($bq, 'kode_barang', $pattern, 'and');
                            $this->whereLikeColumn($bq, 'nama_barang', $pattern);
                        });
                    });
                });
            });
    }

    public function scopeSort(Builder $query, array $filters): Builder
    {
        $sort = $filters['sort'] ?? 'tanggal';
        $column = match ($sort) {
            'barang' => 'barang',
            'jenis_mutasi' => 'jenis_mutasi',
            'jumlah' => 'jumlah',
            default => 'tanggal',
        };

        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if ($column === 'barang') {
            return $query
                ->orderBy(
                    Barang::withTrashed()
                        ->select('nama_barang')
                        ->whereColumn('barang.id', 'mutasi_stok.id_barang')
                        ->limit(1),
                    $direction
                )
                ->orderByDesc('tanggal')
                ->orderByDesc('id');
        }

        if ($column === 'tanggal') {
            return $query
                ->orderBy('tanggal', $direction)
                ->orderBy('id', $direction);
        }

        return $query
            ->orderBy($column, $direction)
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }
}
