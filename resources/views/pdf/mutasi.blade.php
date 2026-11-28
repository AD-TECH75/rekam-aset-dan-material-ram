@extends('pdf.layout')

@section('title', 'Riwayat Transaksi Stok')
@section('heading', 'Riwayat Transaksi Stok')

@section('meta')
<div>Filter: {{ implode(' | ', $filterLines) }}</div>
<div>Jumlah transaksi: {{ $mutasi->count() }}</div>
@stop

@section('content')
<table>
    <thead>
        <tr>
            <th style="width: 24px">No</th>
            <th>Tanggal</th>
            <th>Barang</th>
            <th>Jenis</th>
            <th class="right">Jumlah</th>
            <th>Keperluan</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($mutasi as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                <td>{{ $item->barang?->kode_barang }} - {{ $item->barang?->nama_barang }}</td>
                <td>{{ $item->jenis_mutasi->value }}</td>
                <td class="right">{{ number_format($item->jumlah, 0, ',', '.') }} {{ $item->barang?->satuan }}</td>
                <td>{{ $item->keperluan }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="center">Tidak ada transaksi pada filter ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@stop