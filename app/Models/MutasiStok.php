<?php

namespace App\Models;

use App\Enums\JenisMutasi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class MutasiStok extends Model
{
    use HasFactory, SoftDeletes;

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
        return $query
            ->when($filters['id_barang'] ?? null, fn (Builder $q, $value) => $q->where('id_barang', $value))
            ->when($filters['jenis_mutasi'] ?? null, fn (Builder $q, $value) => $q->where('jenis_mutasi', $value))
            ->when($filters['tanggal_dari'] ?? null, fn (Builder $q, $value) => $q->whereDate('tanggal', '>=', $value))
            ->when($filters['tanggal_sampai'] ?? null, fn (Builder $q, $value) => $q->whereDate('tanggal', '<=', $value));
    }
}
