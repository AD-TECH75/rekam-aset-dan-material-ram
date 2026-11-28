@extends('layouts.app')

@section('title', 'Rekapitulasi Stok')

@section('page_header')
<h1>Rekapitulasi Stok</h1>
@stop

@section('page_content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Total Masuk, Total Keluar, dan Sisa Stok per Barang</h3>
        <div class="card-tools">
            <span class="badge badge-danger">Merah</span>
            <small class="text-muted mr-2">sisa stok kurang dari stok minimum</small>
            @can('export')
                <a href="{{ route('export.rekap.csv') }}" class="btn btn-success btn-xs">
                    <i class="fas fa-file-csv"></i> CSV
                </a>
                <a href="{{ route('export.rekap.pdf') }}" class="btn btn-danger btn-xs">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>
            @endcan
        </div>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
                <tr>
                    <th style="width: 60px">No</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Satuan</th>
                    <th class="text-right">Total Masuk</th>
                    <th class="text-right">Total Keluar</th>
                    <th class="text-right">Sisa Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rekap as $row)
                    <tr class="{{ $row->di_bawah_minimum ? 'table-danger' : '' }}">
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->kode_barang }}</td>
                        <td>{{ $row->nama_barang }}</td>
                        <td>{{ $row->satuan }}</td>
                        <td class="text-right">{{ number_format($row->total_masuk, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row->total_keluar, 0, ',', '.') }}</td>
                        <td class="text-right font-weight-bold">
                            {{ number_format($row->sisa_stok, 0, ',', '.') }}
                            @if ($row->di_bawah_minimum)
                                <span class="badge badge-danger" title="Stok minimum: {{ $row->stok_minimum }}">{{ 'Di bawah minimum' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">Belum ada data barang.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($rekap->isNotEmpty())
                <tfoot>
                    <tr class="bg-light font-weight-bold">
                        <td colspan="4" class="text-right">Total</td>
                        <td class="text-right">{{ number_format($totals['total_masuk'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($totals['total_keluar'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($totals['sisa_stok'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@stop