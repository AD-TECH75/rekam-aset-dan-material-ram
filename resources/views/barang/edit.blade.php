@extends('layouts.app')

@section('title', 'Ubah Barang')

@section('page_header')
    <h1>Ubah Barang</h1>
@stop

@section('page_content')
    <div class="card card-warning">
        <form action="{{ route('barang.update', $barang) }}" method="post">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('barang._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="bi-arrow-counterclockwise"></i> Simpan Perubahan</button>
                <a href="{{ route('barang.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop
