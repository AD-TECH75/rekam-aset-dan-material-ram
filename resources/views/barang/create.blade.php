@extends('layouts.app')

@section('title', 'Tambah Barang')

@section('page_header')
    <h1>Tambah Barang</h1>
@stop

@section('page_content')
    <div class="card card-primary">
        <form action="{{ route('barang.store') }}" method="post">
            @csrf
            <div class="card-body">
                @include('barang._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Simpan</button>
                <a href="{{ route('barang.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop
