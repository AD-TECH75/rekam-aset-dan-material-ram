@extends('adminlte::page')

@section('content_header')
    @yield('page_header')
@stop

@section('content')
    @include('partials.flash')
    @yield('page_content')
@stop

@section('css')
    @stack('styles')
@stop

@section('js')
    @stack('scripts')
@stop

@section('footer')
    <strong>Inventaris Barang Habis Pakai Lab Komputer</strong> &copy; {{ date('Y') }}
@stop

@section('content_top_nav_right')
    @auth
        <li class="nav-item d-flex align-items-center">
            <span class="navbar-text mr-2">
                {{ auth()->user()->name }}
                <span class="badge badge-info">{{ auth()->user()->role->label() }}</span>
            </span>
        </li>
        <li class="nav-item">
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-link nav-link">
                    <i class="fas fa-sign-out-alt"></i> Keluar
                </button>
            </form>
        </li>
    @endauth
@stop
