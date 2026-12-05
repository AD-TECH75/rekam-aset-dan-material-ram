@extends('layouts.app')

@section('title', 'Data Barang')

@section('page_header')
<h1>Data Barang</h1>
@stop

@section('page_content')
@php
    $showActions = $barang->contains(
        fn($item) => auth()->user()->can('update', $item) || auth()->user()->can('delete', $item)
    );
@endphp
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-search"></i> Pencarian &amp; Pengurutan</h3>
    </div>
    <form action="{{ route('barang.index') }}" method="get">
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
                <div class="col-md-6 form-group">
                    <label for="f_search">Cari Barang</label>
                    <div class="input-group">
                        <input type="text" id="f_search" name="search" maxlength="100" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode, nama, atau satuan barang...">
                        @if (filled($filters['search'] ?? null))
                            <a href="{{ route('barang.index', \Illuminate\Support\Arr::except($filters, ['search', 'page'])) }}" class="btn btn-outline-secondary" title="Hapus pencarian" aria-label="Hapus pencarian"><i class="bi bi-x-lg"></i></a>
                        @endif
                    </div>
                </div>
                <div class="col-md-3 form-group">
                    <label for="f_sort">Urutkan</label>
                    <select id="f_sort" name="sort" class="form-control">
                        <option value="kode_barang" @selected(($filters['sort'] ?? 'kode_barang') === 'kode_barang')>Kode Barang</option>
                        <option value="nama_barang" @selected(($filters['sort'] ?? null) === 'nama_barang')>Nama Barang</option>
                        <option value="satuan" @selected(($filters['sort'] ?? null) === 'satuan')>Satuan</option>
                        <option value="stok_minimum" @selected(($filters['sort'] ?? null) === 'stok_minimum')>Stok Minimum</option>
                        <option value="stok_saat_ini" @selected(($filters['sort'] ?? null) === 'stok_saat_ini')>Stok Saat Ini</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label for="f_direction">Arah</label>
                    <select id="f_direction" name="direction" class="form-control">
                        <option value="asc" @selected(($filters['direction'] ?? 'asc') === 'asc')>Menaik (A-Z / Terkecil)</option>
                        <option value="desc" @selected(($filters['direction'] ?? null) === 'desc')>Menurun (Z-A / Terbesar)</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Terapkan</button>
            <a href="{{ route('barang.index') }}" class="btn btn-default">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Barang Habis Pakai</h3>
        @can('create', App\Models\Barang::class)
            <div class="card-tools">
                <a href="{{ route('barang.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus"></i> Tambah Barang
                </a>
            </div>
        @endcan
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
                <tr>
                    <th style="width: 60px">No</th>
                    @include('partials.sortable-th', ['route' => 'barang.index', 'column' => 'kode_barang', 'label' => 'Kode', 'filters' => $filters, 'defaultSort' => 'kode_barang', 'defaultDirection' => 'asc'])
                    @include('partials.sortable-th', ['route' => 'barang.index', 'column' => 'nama_barang', 'label' => 'Nama Barang', 'filters' => $filters, 'defaultSort' => 'kode_barang', 'defaultDirection' => 'asc'])
                    @include('partials.sortable-th', ['route' => 'barang.index', 'column' => 'satuan', 'label' => 'Satuan', 'filters' => $filters, 'defaultSort' => 'kode_barang', 'defaultDirection' => 'asc'])
                    @include('partials.sortable-th', ['route' => 'barang.index', 'column' => 'stok_minimum', 'label' => 'Stok Minimum', 'filters' => $filters, 'defaultSort' => 'kode_barang', 'defaultDirection' => 'asc', 'class' => 'text-right'])
                    @include('partials.sortable-th', ['route' => 'barang.index', 'column' => 'stok_saat_ini', 'label' => 'Stok Saat Ini', 'filters' => $filters, 'defaultSort' => 'kode_barang', 'defaultDirection' => 'asc', 'class' => 'text-right'])
                    @if ($showActions)
                        <th class="col-actions" style="width: 160px">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($barang as $item)
                    <tr>
                        <td>{{ $barang->firstItem() + $loop->index }}</td>
                        <td>{{ $item->kode_barang }}</td>
                        <td>{{ $item->nama_barang }}</td>
                        <td>{{ $item->satuan }}</td>
                        <td class="text-right">{{ $item->stok_minimum }}</td>
                        @php
                            $stokSaatIni = (int) ($item->total_masuk ?? 0) - (int) ($item->total_keluar ?? 0);
                        @endphp
                        <td class="text-right fw-bold">{{ number_format($stokSaatIni, 0, ',', '.') }}</td>
                        @if ($showActions)
                            <td class="col-actions">
                                @can('update', $item)
                                    <a href="{{ route('barang.edit', $item) }}" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil-square"></i> Ubah
                                    </a>
                                @endcan
                                @can('delete', $item)
                                    <form action="{{ route('barang.destroy', $item) }}" method="post" class="d-inline"
                                        onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash3"></i> Hapus
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showActions ? 7 : 6 }}" class="text-center text-muted">Belum ada data barang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($barang->hasPages())
        <div class="card-footer clearfix">
            {{ $barang->links() }}
        </div>
    @endif
</div>
@stop
