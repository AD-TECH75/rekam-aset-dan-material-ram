<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('code') - @yield('title') | {{ config('app.name', 'Rekam Aset dan Material') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 24px 16px;
            background: #081b29;
            color: #ffffff;
        }

        .error-card {
            width: 100%;
            max-width: 480px;
            padding: 36px 32px;
            background: rgba(11, 34, 52, 0.92);
            border: 2px solid #00aaff;
            border-radius: 16px;
            box-shadow: 0 0 25px rgba(0, 170, 255, 0.35);
            text-align: center;
        }

        .error-icon {
            font-size: 48px;
            color: #00aaff;
            margin-bottom: 12px;
            display: inline-block;
        }

        .error-code {
            font-size: 56px;
            font-weight: 700;
            line-height: 1;
            color: #ffffff;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }

        .error-title {
            font-size: 20px;
            font-weight: 600;
            color: #e2f4ff;
            margin-bottom: 10px;
        }

        .error-message {
            font-size: 14px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.78);
            margin-bottom: 24px;
        }

        .error-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }

        .btn-primary,
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }

        .btn-primary {
            background: #00aaff;
            color: #081b29;
            border: 2px solid #00aaff;
        }

        .btn-primary:hover {
            background: #33bbff;
            border-color: #33bbff;
        }

        .btn-secondary {
            background: transparent;
            color: #ffffff;
            border: 2px solid rgba(0, 170, 255, 0.6);
        }

        .btn-secondary:hover {
            background: rgba(0, 170, 255, 0.15);
        }

        .error-brand {
            margin-top: 24px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.45);
        }
    </style>
</head>

<body>
    <main class="error-card" role="main">
        <i class="bi @yield('icon', 'bi-exclamation-triangle') error-icon" aria-hidden="true"></i>
        <div class="error-code">@yield('code')</div>
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-message">@yield('message')</p>

        <div class="error-actions">
            @yield('actions')
        </div>

        <p class="error-brand">{{ config('app.name', 'Rekam Aset dan Material') }}</p>
    </main>
</body>

</html>
