@extends('adminlte::page')

@section('content_top_nav_left')
<li class="nav-item d-flex align-items-center ms-2">
    <span class="text-body-secondary d-none d-md-inline me-1">RAM /</span>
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

    .notif-dropdown {
        width: 340px;
        max-width: 92vw;
    }

    .notif-scroll {
        max-height: 360px;
        overflow-y: auto;
    }

    .page-location {
        font-size: 1.05rem;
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
