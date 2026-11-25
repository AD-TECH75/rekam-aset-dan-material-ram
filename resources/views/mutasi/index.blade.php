@extends('layouts.app')

@section('title', 'Transaksi Stok')

@section('page_header')
    <h1>Transaksi Stok</h1>
@stop

@section('page_content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Riwayat Barang Masuk dan Keluar</h3>
            @can('create', App\Models\MutasiStok::class)
                <div class="card-tools">
                    <a href="{{ route('mutasi.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Transaksi
                    </a>
                </div>
            @endcan
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
                <thead>
                    <tr>
                        <th style="width: 60px">No</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th class="text-right">Jumlah</th>
                        <th>Keperluan</th>
                        <th style="width: 160px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mutasi as $item)
                        <tr>
                            <td>{{ $mutasi->firstItem() + $loop->index }}</td>
                            <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td>{{ $item->barang?->kode_barang }} - {{ $item->barang?->nama_barang }}</td>
                            <td>
                                <span class="badge {{ $item->jenis_mutasi->value === 'Masuk' ? 'badge-success' : 'badge-danger' }}">
                                    {{ $item->jenis_mutasi->value }}
                                </span>
                            </td>
                            <td class="text-right">{{ $item->jumlah }} {{ $item->barang?->satuan }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($item->keperluan, 40) }}</td>
                            <td>
                                @can('update', $item)
                                    <a href="{{ route('mutasi.edit', $item) }}" class="btn btn-warning btn-xs">
                                        <i class="fas fa-edit"></i> Ubah
                                    </a>
                                @endcan
                                @can('delete', $item)
                                    <form action="{{ route('mutasi.destroy', $item) }}" method="post" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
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
                            <td colspan="7" class="text-center text-muted">Belum ada transaksi.</td>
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
