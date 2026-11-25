@extends('layouts.app')

@section('title', 'Data Barang')

@section('page_header')
    <h1>Data Barang</h1>
@stop

@section('page_content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Barang Habis Pakai</h3>
            @can('create', App\Models\Barang::class)
                <div class="card-tools">
                    <a href="{{ route('barang.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Barang
                    </a>
                </div>
            @endcan
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
                <thead>
                    <tr>
                        <th style="width: 60px">No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th class="text-right">Stok Minimum</th>
                        <th style="width: 160px">Aksi</th>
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
                            <td>
                                @can('update', $item)
                                    <a href="{{ route('barang.edit', $item) }}" class="btn btn-warning btn-xs">
                                        <i class="fas fa-edit"></i> Ubah
                                    </a>
                                @endcan
                                @can('delete', $item)
                                    <form action="{{ route('barang.destroy', $item) }}" method="post" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-xs">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada data barang.</td>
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
