@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('page_header')
    <h1>Tambah Pengguna</h1>
@stop

@section('page_content')
    <div class="card card-primary">
        <form action="{{ route('users.store') }}" method="post">
            @csrf
            <div class="card-body">
                @include('users._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Simpan</button>
                <a href="{{ route('users.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop
