<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <meta name="description" content="Rekam Aset dan Material (RAM) - Sistem inventaris barang habis pakai Laboratorium Komputer: catat barang masuk dan keluar, pantau sisa stok otomatis, dan peringatan stok menipis.">
    <meta name="keywords" content="inventaris, aset, material, laboratorium komputer, stok barang, RAM, mutasi stok">
    <meta name="author" content="RAM - Rekam Aset dan Material">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', config('app.name'))">
    <meta property="og:description" content="Sistem inventaris barang habis pakai Laboratorium Komputer: catat barang masuk dan keluar, pantau sisa stok otomatis, dan peringatan stok menipis.">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', config('app.name'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
</head>

<body>
    @yield('content')
    @stack('scripts')
</body>

</html>
