@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('page_header')
    <h1>Ubah Pengguna</h1>
@stop

@section('page_content')
    <div class="card card-warning">
        <form action="{{ route('users.update', $user) }}" method="post">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('users._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Simpan Perubahan</button>
                <a href="{{ route('users.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop
