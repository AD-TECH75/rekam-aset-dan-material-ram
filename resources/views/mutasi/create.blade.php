@extends('layouts.app')

@section('title', 'Tambah Transaksi')

@section('page_header')
    <h1>Tambah Transaksi</h1>
@stop

@section('page_content')
    <div class="card card-primary">
        <form action="{{ route('mutasi.store') }}" method="post">
            @csrf
            <div class="card-body">
                @include('mutasi._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Simpan</button>
                <a href="{{ route('mutasi.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop
