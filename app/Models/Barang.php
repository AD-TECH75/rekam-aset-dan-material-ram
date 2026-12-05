<?php

namespace App\Models;

use App\Enums\JenisMutasi;
use App\Models\Concerns\HasLikeSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use HasFactory, HasLikeSearch, SoftDeletes;

    protected $table = 'barang';

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'satuan',
        'stok_minimum',
    ];

    protected function casts(): array
    {
        return [
            'stok_minimum' => 'integer',
        ];
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_barang');
    }

    public function getSisaStok(?int $exceptMutasiId = null): int
    {
        $totals = $this->mutasiStok() // otomatis hanya transaksi yang belum soft delete
            ->when($exceptMutasiId, fn ($query) => $query->where('id', '!=', $exceptMutasiId))
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN jenis_mutasi = ? THEN jumlah ELSE 0 END), 0) AS total_masuk',
                [JenisMutasi::Masuk->value]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN jenis_mutasi = ? THEN jumlah ELSE 0 END), 0) AS total_keluar',
                [JenisMutasi::Keluar->value]
            )
            ->first();

        return (int) $totals->total_masuk - (int) $totals->total_keluar;
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $rawSearch = $filters['search'] ?? '';
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        if ($search !== '') {
            $pattern = $this->makeLikePattern($search);

            $query->where(function (Builder $sub) use ($pattern): void {
                $this->whereLikeColumn($sub, 'kode_barang', $pattern, 'and');
                $this->whereLikeColumn($sub, 'nama_barang', $pattern);
                $this->whereLikeColumn($sub, 'satuan', $pattern);
            });
        }

        return $query;
    }

    public function scopeSort(Builder $query, array $filters): Builder
    {
        $sort = $filters['sort'] ?? 'kode_barang';
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'stok_saat_ini') {
            return $query
                ->orderByRaw(
                    '(SELECT COALESCE(SUM(CASE WHEN jenis_mutasi = ? THEN jumlah WHEN jenis_mutasi = ? THEN -jumlah ELSE 0 END), 0) FROM mutasi_stok WHERE mutasi_stok.id_barang = barang.id AND mutasi_stok.deleted_at IS NULL) ' . $direction,
                    [JenisMutasi::Masuk->value, JenisMutasi::Keluar->value]
                )
                ->orderBy('id', $direction);
        }

        $column = match ($sort) {
            'nama_barang' => 'nama_barang',
            'satuan' => 'satuan',
            'stok_minimum' => 'stok_minimum',
            default => 'kode_barang',
        };

        return $query
            ->orderBy($column, $direction)
            ->orderBy('id', $direction);
    }
}
