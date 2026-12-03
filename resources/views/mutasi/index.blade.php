@extends('layouts.app')

@section('title', 'Transaksi Stok')

@section('page_header')
<h1>Transaksi Stok</h1>
@stop

@section('page_content')
@php
    $showActions = $mutasi->contains(
        fn($item) => auth()->user()->can('update', $item) || auth()->user()->can('delete', $item)
    );
@endphp
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-funnel"></i> Filter Riwayat</h3>
    </div>
    <form action="{{ route('mutasi.index') }}" method="get">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="f_id_barang">Barang</label>
                    <select id="f_id_barang" name="id_barang" class="form-control">
                        <option value="">Semua barang</option>
                        @foreach ($barangList as $barang)
                            <option value="{{ $barang->id }}" @selected(($filters['id_barang'] ?? null) == $barang->id)>
                                {{ $barang->kode_barang }} - {{ $barang->nama_barang }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label for="f_jenis_mutasi">Jenis</label>
                    <select id="f_jenis_mutasi" name="jenis_mutasi" class="form-control">
                        <option value="">Semua</option>
                        <option value="Masuk" @selected(($filters['jenis_mutasi'] ?? null) === 'Masuk')>Masuk</option>
                        <option value="Keluar" @selected(($filters['jenis_mutasi'] ?? null) === 'Keluar')>Keluar</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label for="f_tanggal_dari">Dari Tanggal</label>
                    <input type="date" id="f_tanggal_dari" name="tanggal_dari" class="form-control"
                        value="{{ $filters['tanggal_dari'] ?? '' }}">
                </div>
                <div class="col-md-3 form-group">
                    <label for="f_tanggal_sampai">Sampai Tanggal</label>
                    <input type="date" id="f_tanggal_sampai" name="tanggal_sampai" class="form-control"
                        value="{{ $filters['tanggal_sampai'] ?? '' }}">
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-md-6 form-group">
                    <label for="f_search">Cari Transaksi</label>
                    <div class="input-group">
                        <input type="text" id="f_search" name="search" maxlength="100" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Cari keperluan, kode, atau nama barang...">
                        @if (filled($filters['search'] ?? null))
                            <a href="{{ route('mutasi.index', \Illuminate\Support\Arr::except($filters, ['search', 'page'])) }}" class="btn btn-outline-secondary" title="Hapus pencarian" aria-label="Hapus pencarian"><i class="bi bi-x-lg"></i></a>
                        @endif
                    </div>
                </div>
                <div class="col-md-3 form-group">
                    <label for="f_sort">Urutkan</label>
                    <select id="f_sort" name="sort" class="form-control">
                        <option value="tanggal" @selected(($filters['sort'] ?? 'tanggal') === 'tanggal')>Tanggal</option>
                        <option value="barang" @selected(($filters['sort'] ?? null) === 'barang')>Barang</option>
                        <option value="jenis_mutasi" @selected(($filters['sort'] ?? null) === 'jenis_mutasi')>Jenis</option>
                        <option value="jumlah" @selected(($filters['sort'] ?? null) === 'jumlah')>Jumlah</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label for="f_direction">Arah</label>
                    <select id="f_direction" name="direction" class="form-control">
                        <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>Menurun (Terbaru / Z-A)</option>
                        <option value="asc" @selected(($filters['direction'] ?? null) === 'asc')>Menaik (Terlama / A-Z)</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Terapkan</button>
            <a href="{{ route('mutasi.index') }}" class="btn btn-default">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Riwayat Barang Masuk dan Keluar</h3>
        <div class="card-tools">
            @can('export')
                <a href="{{ route('export.riwayat.csv', $filters) }}" class="btn btn-success btn-sm">
                    <i class="bi bi-filetype-csv"></i> CSV
                </a>
                <a href="{{ route('export.riwayat.pdf', $filters) }}" class="btn btn-danger btn-sm">
                    <i class="bi bi-filetype-pdf"></i> PDF
                </a>
            @endcan
            @can('create', App\Models\MutasiStok::class)
                <a href="{{ route('mutasi.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus"></i> Tambah Transaksi
                </a>
            @endcan
        </div>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
                <tr>
                    <th style="width: 60px">No</th>
                    @include('partials.sortable-th', ['route' => 'mutasi.index', 'column' => 'tanggal', 'label' => 'Tanggal', 'filters' => $filters, 'defaultSort' => 'tanggal', 'defaultDirection' => 'desc'])
                    @include('partials.sortable-th', ['route' => 'mutasi.index', 'column' => 'barang', 'label' => 'Barang', 'filters' => $filters, 'defaultSort' => 'tanggal', 'defaultDirection' => 'desc'])
                    @include('partials.sortable-th', ['route' => 'mutasi.index', 'column' => 'jenis_mutasi', 'label' => 'Jenis', 'filters' => $filters, 'defaultSort' => 'tanggal', 'defaultDirection' => 'desc'])
                    @include('partials.sortable-th', ['route' => 'mutasi.index', 'column' => 'jumlah', 'label' => 'Jumlah', 'filters' => $filters, 'defaultSort' => 'tanggal', 'defaultDirection' => 'desc', 'class' => 'text-right'])
                    <th>Keperluan</th>
                    @if ($showActions)
                        <th class="col-actions" style="width: 160px">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($mutasi as $item)
                    <tr>
                        <td>{{ $mutasi->firstItem() + $loop->index }}</td>
                        <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $item->barang?->kode_barang }} - {{ $item->barang?->nama_barang }}</td>
                        <td>
                            <span
                                class="badge {{ $item->jenis_mutasi->value === 'Masuk' ? 'text-bg-success' : 'text-bg-danger' }}">
                                {{ $item->jenis_mutasi->value }}
                            </span>
                        </td>
                        <td class="text-right">{{ $item->jumlah }} {{ $item->barang?->satuan }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($item->keperluan, 40) }}</td>
                        @if ($showActions)
                            <td class="col-actions">
                                @can('update', $item)
                                    <a href="{{ route('mutasi.edit', $item) }}" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil-square"></i> Ubah
                                    </a>
                                @endcan
                                @can('delete', $item)
                                    <form action="{{ route('mutasi.destroy', $item) }}" method="post" class="d-inline"
                                        onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showActions ? 7 : 6 }}" class="text-center text-muted">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($mutasi->hasPages())
        <div class="card-footer clearfix">
            {{ $mutasi->links() }}
        </div>
    @endif
</div>
@stop
