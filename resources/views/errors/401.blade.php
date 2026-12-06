@extends('errors.layout')

@section('code', '401')
@section('title', 'Belum Terautentikasi')
@section('icon', 'bi-shield-lock')
@section('message', 'Anda harus masuk terlebih dahulu untuk mengakses halaman ini.')

@section('actions')
    <a href="{{ url('/login') }}" class="btn-primary">
        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
        Masuk
    </a>
    <a href="{{ url('/') }}" class="btn-secondary">
        <i class="bi bi-house" aria-hidden="true"></i>
        Beranda
    </a>
@endsection
