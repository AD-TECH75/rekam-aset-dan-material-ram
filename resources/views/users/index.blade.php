@extends('layouts.app')

@section('title', 'Pengguna')

@section('page_header')
<h1>Pengguna</h1>
@stop

@section('page_content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Akun Aktif</h3>
        <div class="card-tools">
            <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus"></i> Tambah Pengguna
            </a>
        </div>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
                <tr>
                    <th style="width: 60px">No</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th style="width: 190px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $item)
                    <tr>
                        <td>{{ $users->firstItem() + $loop->index }}</td>
                        <td>
                            {{ $item->name }}
                            @if ($item->is(auth()->user()))
                                <span class="badge text-bg-secondary">Anda</span>
                            @endif
                            @if ($item->avatar_url)
                                <span class="badge text-bg-warning ms-1">Foto custom</span>
                            @endif
                        </td>
                        <td>{{ $item->email }}</td>
                        <td><span class="badge text-bg-info">{{ $item->role->label() }}</span></td>
                        <td>
                            <a href="{{ route('users.edit', $item) }}" class="btn btn-warning btn-sm">
                                <i class="bi bi-pencil-square"></i> Ubah
                            </a>
                            @if ($item->avatar_url)
                                <form action="{{ route('users.avatar.reset', $item) }}" method="post" class="d-inline"
                                    onsubmit="return confirm('Kembalikan foto profil pengguna ini ke bawaan?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-secondary" title="Kembalikan foto ke bawaan">
                                        <i class="bi bi-image"></i> Reset foto
                                    </button>
                                </form>
                            @endif
                            @unless ($item->is(auth()->user()))
                                <form action="{{ route('users.destroy', $item) }}" method="post" class="d-inline"
                                    onsubmit="return confirm('Yakin ingin menonaktifkan akun ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="bi bi-person-slash"></i> Nonaktifkan
                                    </button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">Belum ada pengguna.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="card-footer clearfix">
            {{ $users->links() }}
        </div>
    @endif
</div>
@stop
