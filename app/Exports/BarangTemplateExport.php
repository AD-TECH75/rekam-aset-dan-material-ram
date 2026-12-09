<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BarangTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'kode_barang',
            'nama_barang',
            'satuan',
            'stok_minimum',
        ];
    }

    public function array(): array
    {
        return [
            ['BRG-001', 'Kertas A4 80gsm', 'rim', 5],
            ['BRG-002', 'Tinta Printer Hitam', 'botol', 2],
        ];
    }
}
