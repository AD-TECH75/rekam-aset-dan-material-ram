@extends('errors.layout')

@section('code', '503')
@section('title', 'Layanan Sedang Pemeliharaan')
@section('icon', 'bi-tools')
@section('message', 'Aplikasi sedang dalam pemeliharaan untuk peningkatan layanan. Silakan kembali beberapa saat lagi.')

@section('actions')
    <button type="button" class="btn-primary" onclick="window.location.reload()">
        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
        Muat Ulang
    </button>
@endsection
