@extends('layouts.app')

@section('title', 'Data Terhapus')

@section('page_header')
<h1>Data Terhapus</h1>
@stop

@section('page_content')
@php($tabs = ['barang' => 'Barang', 'mutasi' => 'Transaksi', 'users' => 'Pengguna'])

<ul class="nav nav-tabs mb-3">
    @foreach ($tabs as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $type === $key ? 'active' : '' }}" href="{{ route('trash.index', $key) }}">
                {{ $label }} <span class="badge badge-secondary">{{ $counts[$key] }}</span>
            </a>
        </li>
    @endforeach
</ul>

<div class="card">
    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
                <tr>
                    @if ($type === 'barang')
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                    @elseif ($type === 'mutasi')
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th class="text-right">Jumlah</th>
                        <th>Keperluan</th>
                    @else
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                    @endif
                    <th>Dihapus Pada</th>
                    <th style="width: 120px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        @if ($type === 'barang')
                            <td>{{ $item->kode_barang }}</td>
                            <td>{{ $item->nama_barang }}</td>
                            <td>{{ $item->satuan }}</td>
                        @elseif ($type === 'mutasi')
                            <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td>
                                {{ $item->barang?->kode_barang }} - {{ $item->barang?->nama_barang }}
                                @if ($item->barang?->trashed())
                                    <span class="badge text-bg-warning">barang terhapus</span>
                                @endif
                            </td>
                            <td>
                                <span
                                    class="badge {{ $item->jenis_mutasi->value === 'Masuk' ? 'text-bg-success' : 'text-bg-danger' }}">
                                    {{ $item->jenis_mutasi->value }}
                                </span>
                            </td>
                            <td class="text-right">{{ $item->jumlah }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($item->keperluan, 40) }}</td>
                        @else
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->email }}</td>
                            <td><span class="badge text-bg-info">{{ $item->role->label() }}</span></td>
                        @endif
                        <td>{{ $item->deleted_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <form action="{{ route('trash.restore', ['type' => $type, 'id' => $item->id]) }}" method="post"
                                onsubmit="return confirm('Pulihkan data ini?')">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="bi bi-arrow-counterclockwise"></i> Aktifkan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">Tidak ada data terhapus.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($items->hasPages())
        <div class="card-footer clearfix">
            {{ $items->links() }}
        </div>
    @endif
</div>
@stop
