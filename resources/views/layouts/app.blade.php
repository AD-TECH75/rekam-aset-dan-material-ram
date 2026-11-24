@extends('adminlte::page')

@section('content_header')
    @yield('page_header')
@stop

@section('content')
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
