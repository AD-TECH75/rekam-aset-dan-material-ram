@extends('layouts.app')

@section('title', 'home')

@section('page_header')
    <h1>Beranda</h1>
@stop

@section('page_content')
    <div class="callout callout-success">
        <h5><i class="fas fa-check"></i> Setup berhasil</h5>
        <p>Proyek Inventaris Barang Habis Pakai Lab Komputer sudah berjalan dengan AdminLTE dan database Neon.</p>
    </div>

    <div class="callout callout-info">
        <h5>Selamat datang, {{ auth()->user()->name }}</h5>
        <p>Peran Anda: <strong>{{ auth()->user()->role->label() }}</strong></p>
    </div>
@stop
