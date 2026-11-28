<!DOCTYPE html>
<html lang="id">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>@yield('title')</title>
    <style>
        @page {
            margin: 28px 32px;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            color: #222;
        }

        h1 {
            font-size: 15px;
            margin: 0 0 4px;
        }

        .meta {
            color: #555;
            margin-bottom: 12px;
            line-height: 1.5;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #999;
            padding: 4px 6px;
            vertical-align: top;
        }

        th {
            background: #e9ecef;
            text-align: left;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        tr.danger td {
            background: #f8d7da;
        }

        tfoot td {
            font-weight: bold;
            background: #f4f4f4;
        }
    </style>
</head>

<body>
    <h1>@yield('heading')</h1>
    <div class="meta">
        <div>{{ config('app.name') }}</div>
        <div>Dicetak: {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->name }}</div>
        @yield('meta')
    </div>

    @yield('content')
</body>

</html>