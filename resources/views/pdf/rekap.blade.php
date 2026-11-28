@extends('pdf.layout')

@section('title', 'Rekapitulasi Stok')
@section('heading', 'Rekapitulasi Stok Barang Habis Pakai')

@section('content')
<table>
    <thead>
        <tr>
            <th style="width: 24px">No</th>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Satuan</th>
            <th class="right">Masuk</th>
            <th class="right">Keluar</th>
            <th class="right">Sisa</th>
            <th class="right">Minimum</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rekap as $row)
            <tr class="{{ $row->di_bawah_minimum ? 'danger' : '' }}">
                <td>{{ $loop->iteration }}</td>
                <td>{{ $row->kode_barang }}</td>
                <td>{{ $row->nama_barang }}</td>
                <td>{{ $row->satuan }}</td>
                <td class="right">{{ number_format($row->total_masuk, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($row->total_keluar, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($row->sisa_stok, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($row->stok_minimum, 0, ',', '.') }}</td>
                <td>{{ $row->di_bawah_minimum ? 'Di bawah minimum' : 'Aman' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="center">Belum ada data barang.</td>
            </tr>
        @endforelse
    </tbody>
    @if ($rekap->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="4" class="right">Total</td>
                <td class="right">{{ number_format($totals['total_masuk'], 0, ',', '.') }}</td>
                <td class="right">{{ number_format($totals['total_keluar'], 0, ',', '.') }}</td>
                <td class="right">{{ number_format($totals['sisa_stok'], 0, ',', '.') }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    @endif
</table>
@stop