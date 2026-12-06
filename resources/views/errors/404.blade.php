@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('icon', 'bi-search')
@section('message', 'Halaman atau data yang Anda cari tidak ditemukan atau sudah dipindahkan.')

@section('actions')
    <a href="{{ url('/') }}" class="btn-primary">
        <i class="bi bi-house" aria-hidden="true"></i>
        Kembali ke Beranda
    </a>
    <button type="button" class="btn-secondary" onclick="window.history.back()">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Halaman Sebelumnya
    </button>
@endsection
