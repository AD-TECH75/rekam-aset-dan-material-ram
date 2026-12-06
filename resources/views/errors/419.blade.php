@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Telah Kedaluwarsa')
@section('icon', 'bi-clock-history')
@section('message', 'Sesi halaman Anda telah habis karena terlalu lama tidak aktif. Silakan muat ulang halaman dan coba lagi.')

@section('actions')
    <button type="button" class="btn-primary" onclick="window.location.reload()">
        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
        Muat Ulang Halaman
    </button>
    <a href="{{ url('/') }}" class="btn-secondary">
        <i class="bi bi-house" aria-hidden="true"></i>
        Kembali ke Beranda
    </a>
@endsection
