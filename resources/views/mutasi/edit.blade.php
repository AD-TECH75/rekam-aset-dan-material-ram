@extends('layouts.app')

@section('title', 'Ubah Transaksi')

@section('page_header')
    <h1>Ubah Transaksi</h1>
@stop

@section('page_content')
    <div class="card card-warning">
        <form action="{{ route('mutasi.update', $mutasi) }}" method="post">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('mutasi._form')
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Simpan Perubahan</button>
                <a href="{{ route('mutasi.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop
