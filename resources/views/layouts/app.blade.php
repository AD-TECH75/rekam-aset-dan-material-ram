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
    <li class="nav-item">
        <button type="button" id="theme-toggle" class="nav-link btn btn-link" aria-label="Ganti tema" title="Ganti tema">
            <i class="bi bi-moon-stars-fill"></i>
        </button>
        <script>
            (() => {
                const KEY = 'lte-theme';
                const root = document.documentElement;
                const button = document.getElementById('theme-toggle');
                const icon = button.querySelector('i');

                const current = () => (root.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light');

                const apply = (mode) => {
                    root.setAttribute('data-bs-theme', mode);
                    root.style.colorScheme = mode;
                    icon.className = mode === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
                    button.title = mode === 'dark' ? 'Ganti ke tema terang' : 'Ganti ke tema gelap';
                };

                apply(current());

                button.addEventListener('click', () => {
                    const next = current() === 'dark' ? 'light' : 'dark';
                    try { localStorage.setItem(KEY, next); } catch (e) { }
                    apply(next);
                });
            })();
        </script>
    </li>
    <li class="nav-item">
        @csrf
        <form action="{{ route('logout') }}" method="POST" class="d-inline">
            <button type="submit" class="btn btn-link nav-link">
                <i class="bi bi-box-arrow-right"></i> Keluar
            </button>
        </form>
    </li>
@endauth
@stop