@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Kesalahan Server')
@section('icon', 'bi-bug')
@section('message', 'Maaf, terjadi gangguan pada server kami. Silakan coba beberapa saat lagi.')

@section('actions')
    <button type="button" class="btn-primary" onclick="window.location.reload()">
        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
        Coba Lagi
    </button>
    <a href="{{ url('/') }}" class="btn-secondary">
        <i class="bi bi-house" aria-hidden="true"></i>
        Kembali ke Beranda
    </a>
@endsection
