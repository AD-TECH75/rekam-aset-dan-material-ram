@extends('layouts.app')

@section('title', 'Dashboard')

@section('page_header')
<h1>Dashboard</h1>
@stop

@section('page_content')
<p class="text-muted">
    Selamat datang, <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->role->label() }}).
</p>

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $jumlahBarang }}</h3>
                <p>Jenis Barang</p>
            </div>
            <div class="icon"><i class="bi bi-box-seam"></i></div>
            <a href="{{ route('barang.index') }}" class="small-box-footer">
                Lihat data barang <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box {{ $lowStock->isEmpty() ? 'bg-success' : 'bg-danger' }}">
            <div class="inner">
                <h3>{{ $lowStock->count() }}</h3>
                <p>Di Bawah Stok Minimum</p>
            </div>
            <div class="icon"><i class="bi bi-exclamation-triangle"></i></div>
            <a href="{{ route('rekap.index') }}" class="small-box-footer">
                Lihat rekapitulasi <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $summary['masuk'] }}</h3>
                <p>Transaksi Masuk ({{ now()->translatedFormat('F Y') }})</p>
            </div>
            <div class="icon"><i class="bi bi-arrow-down-circle"></i></div>
            <a href="{{ route('mutasi.index', [
    'jenis_mutasi' => 'Masuk',
    'tanggal_dari' => now()->startOfMonth()->toDateString(),
    'tanggal_sampai' => now()->endOfMonth()->toDateString(),
]) }}" class="small-box-footer">
                Lihat transaksi <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>{{ $summary['keluar'] }}</h3>
                <p>Transaksi Keluar ({{ now()->translatedFormat('F Y') }})</p>
            </div>
            <div class="icon"><i class="bi bi-arrow-up-circle"></i></div>
            <a href="{{ route('mutasi.index', [
    'jenis_mutasi' => 'Keluar',
    'tanggal_dari' => now()->startOfMonth()->toDateString(),
    'tanggal_sampai' => now()->endOfMonth()->toDateString(),
]) }}" class="small-box-footer">
                Lihat transaksi <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline {{ $lowStock->isEmpty() ? 'card-success' : 'card-danger' }}">
            <div class="card-header">
                <h3 class="card-title">
                    <i
                        class="bi bi-exclamation-triangle {{ $lowStock->isEmpty() ? 'text-success' : 'text-danger' }}"></i>
                    Barang di Bawah Stok Minimum
                </h3>
            </div>

            @if ($lowStock->isEmpty())
                <div class="card-body text-success">
                    <i class="bi bi-check-circle"></i> Semua barang berada di atas atau sama dengan stok minimum.
                </div>
            @else
                <div class="card-body table-responsive p-0">
                    <table class="table table-sm table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th class="text-right">Sisa</th>
                                <th class="text-right">Minimum</th>
                                <th class="text-right">Kurang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lowStock as $row)
                                <tr class="table-danger">
                                    <td>{{ $row->kode_barang }}</td>
                                    <td>{{ $row->nama_barang }}</td>
                                    <td class="text-right font-weight-bold text-danger">
                                        {{ number_format($row->sisa_stok, 0, ',', '.') }} {{ $row->satuan }}
                                    </td>
                                    <td class="text-right">{{ number_format($row->stok_minimum, 0, ',', '.') }}</td>
                                    <td class="text-right">
                                        {{ number_format($row->stok_minimum - $row->sisa_stok, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title">Transaksi Terbaru</h3>
                <div class="card-tools">
                    <a href="{{ route('mutasi.index') }}" class="btn btn-tool">Lihat semua</a>
                </div>
            </div>

            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th class="text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($latest as $item)
                            <tr>
                                <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                                <td>{{ $item->barang?->kode_barang }} - {{ $item->barang?->nama_barang }}</td>
                                <td>
                                    <span
                                        class="badge {{ $item->jenis_mutasi->value === 'Masuk' ? 'badge-success' : 'badge-danger' }}">
                                        {{ $item->jenis_mutasi->value }}
                                    </span>
                                </td>
                                <td class="text-right">{{ $item->jumlah }} {{ $item->barang?->satuan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop