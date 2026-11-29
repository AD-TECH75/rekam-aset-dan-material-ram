<?php

namespace App\Exports;

use App\Exports\Concerns\NeutralizesFormulas;
use App\Models\Barang;
use App\Services\RekapService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RekapExport implements FromCollection, WithCustomCsvSettings, WithHeadings, WithMapping
{
    use NeutralizesFormulas;

    public function __construct(private RekapService $rekapService) {}

    public function collection(): Collection
    {
        return $this->rekapService->getRekap();
    }

    public function headings(): array
    {
        return [
            'Kode Barang',
            'Nama Barang',
            'Satuan',
            'Total Masuk',
            'Total Keluar',
            'Sisa Stok',
            'Stok Minimum',
            'Status',
        ];
    }

    /**
     * @param  Barang  $row
     */
    public function map($row): array
    {
        return [
            $this->safe($row->kode_barang),
            $this->safe($row->nama_barang),
            $this->safe($row->satuan),
            (string) $row->total_masuk,
            (string) $row->total_keluar,
            (string) $row->sisa_stok,
            (string) $row->stok_minimum,
            $row->di_bawah_minimum ? 'Di bawah minimum' : 'Aman',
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
