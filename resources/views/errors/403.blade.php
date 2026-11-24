@extends('layouts.app')

@section('title', 'Akses Ditolak')

@section('page_header')
    <h1>Akses Ditolak</h1>
@stop

@section('page_content')
    <div class="callout callout-danger">
        <h5><i class="fas fa-ban"></i> 403</h5>
        <p>{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk halaman ini.' }}</p>
        <a href="{{ route('home') }}" class="btn btn-default">Kembali ke Beranda</a>
    </div>
@stop
