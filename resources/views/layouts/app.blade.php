@extends('adminlte::page')

@section('meta_tags')
    <meta name="description" content="Rekam Aset dan Material (RAM) - Sistem inventaris barang habis pakai Laboratorium Komputer: catat barang masuk dan keluar, pantau sisa stok otomatis, dan peringatan stok menipis.">
    <meta name="keywords" content="inventaris, aset, material, laboratorium komputer, stok barang, RAM, mutasi stok">
    <meta name="author" content="RAM - Rekam Aset dan Material">
    <meta name="robots" content="noindex, nofollow">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', config('app.name'))">
    <meta property="og:description" content="Sistem inventaris barang habis pakai Laboratorium Komputer.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
@stop

@section('content_top_nav_left')
<li class="nav-item d-flex align-items-center ms-2">
    <span class="page-location fw-semibold">@yield('title')</span>
</li>
@stop

{{-- Urutan tampil dari kiri ke kanan = urutan tiga @include di bawah --}}
@section('content_top_nav_right')
@auth
    @include('partials.navbar.notifications')
    @include('partials.navbar.theme-toggle')
    @include('partials.navbar.account')
@endauth
@stop

@section('content')
<style>
    .avatar-circle {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border-radius: 50%;
        color: #fff;
        font-weight: 600;
        line-height: 1;
        overflow: hidden;
        user-select: none;
    }

    .avatar-circle img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .account-dropdown {
        min-width: 280px;
    }

    .notif-badge-pill {
        font-size: 0.65rem;
        padding: 0.2em 0.45em;
        line-height: 1;
    }

    .notif-dropdown {
        width: 340px;
        max-width: 92vw;
    }

    .notif-scroll {
        max-height: 360px;
        overflow-y: auto;
    }

    @media (max-width: 575.98px) {
        #notif-menu {
            position: static;
        }

        #notif-menu .notif-dropdown {
            position: fixed;
            top: 3.5rem;
            left: 0.75rem;
            right: 0.75rem;
            width: auto;
            max-width: none;
            transform: none !important;
            z-index: 1055;
        }

        .notif-scroll {
            max-height: 60vh;
        }
    }

    .page-location {
        font-size: 1.05rem;
    }

    .text-right {
        text-align: right !important;
    }
</style>
<script>
    document.querySelector('.app-sidebar')
        ?.setAttribute('data-bs-theme', document.documentElement.getAttribute('data-bs-theme') || 'light');
</script>

@include('partials.flash')
@yield('page_content')
@stop

@section('js')
@stack('scripts')
@stop

@section('footer')
<strong>Inventaris Barang Habis Pakai Lab Komputer</strong> &copy; {{ date('Y') }}
@stop
