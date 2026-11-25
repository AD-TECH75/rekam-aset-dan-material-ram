<?php

namespace App\Models;

use App\Enums\JenisMutasi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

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
}
