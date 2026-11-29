<?php

namespace App\Exports;

use App\Exports\Concerns\NeutralizesFormulas;
use App\Models\MutasiStok;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MutasiStokExport implements FromCollection, WithCustomCsvSettings, WithHeadings, WithMapping
{
    use NeutralizesFormulas;

    /**
     * @param  array<string, mixed>  $filters  Filter yang sama dengan halaman Transaksi Stok
     */
    public function __construct(private array $filters = []) {}

    public function collection(): Collection
    {
        return MutasiStok::query() // otomatis hanya transaksi yang belum soft delete
            ->filter($this->filters)
            ->with(['barang' => fn ($query) => $query->withTrashed()])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Kode Barang',
            'Nama Barang',
            'Jenis',
            'Jumlah',
            'Satuan',
            'Keperluan',
        ];
    }

    /**
     * @param  MutasiStok  $row
     */
    public function map($row): array
    {
        return [
            $row->tanggal->format('Y-m-d'),
            $this->safe($row->barang?->kode_barang),
            $this->safe($row->barang?->nama_barang),
            $row->jenis_mutasi->value,
            $row->jumlah,
            $this->safe($row->barang?->satuan),
            $this->safe($row->keperluan),
        ];
    }

    public function getCsvSettings(): array
    {
        return [
            'delimiter' => ';',
            'use_bom' => true,
        ];
    }
}
