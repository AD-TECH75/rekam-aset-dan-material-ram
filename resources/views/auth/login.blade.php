@php
    $panel = $panel ?? 'login';
    $isForgot = $panel === 'forgot';
    $rateLimited = (bool) ($rateLimited ?? false);
    $retryAfter = max(1, (int) ($retryAfter ?? 60));
    $loginRateLimited = $rateLimited && ! $isForgot;
    $forgotRateLimited = $rateLimited && $isForgot;
    $appName = config('app.name');
    $loginTitle = 'RAM - Login';
    $forgotTitle = 'RAM - Lupa Kata Sandi';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>{{ $isForgot ? $forgotTitle : $loginTitle }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
</head>
<body>
    <div @class(['wrapper', 'active' => $isForgot])
         data-login-url="{{ route('login') }}"
         data-forgot-url="{{ route('password.request') }}"
         data-login-title="{{ $loginTitle }}"
         data-forgot-title="{{ $forgotTitle }}">
        <span class="bg-animate"></span>
        <span class="bg-animate2"></span>

        <div class="form-box login" @if ($isForgot) inert @endif>
            <h2 class="animation" style="--i: 0; --j: 21">Masuk</h2>
            <p class="form-subtitle">{{ $appName }}</p>

            <form id="loginForm" action="{{ route('login.store') }}" method="post">
                @csrf

                <div class="input-box animation" style="--i: 1; --j: 22">
                    <input type="email" id="login-email" name="email" value="{{ $isForgot ? '' : old('email', $loginRateLimited ? request()->input('email') : '') }}"
                           placeholder=" " autocomplete="username" required @if (! $isForgot && ! $loginRateLimited) autofocus @endif @disabled($loginRateLimited)>
                    <label for="login-email">Email</label>
                    <i class="bi bi-envelope"></i>
                </div>

                <div class="input-box animation" style="--i: 2; --j: 23">
                    <input type="password" id="login-password" name="password"
                           placeholder=" " autocomplete="current-password" required @disabled($loginRateLimited)>
                    <label for="login-password">Kata sandi</label>
                    <i class="bi bi-lock"></i>
                </div>

                <label class="remember animation" style="--i: 3; --j: 24">
                    <input type="checkbox" name="remember" value="1" @disabled($loginRateLimited)>
                    Ingat saya
                </label>

                <button type="submit" class="btn animation" style="--i: 4; --j: 25" @disabled($loginRateLimited)>Masuk</button>

                @if ($loginRateLimited)
                    <div class="animation" style="--i: 5; --j: 26">
                        <div class="error-msg rate-limit-msg" role="alert" data-rate-limit-box data-retry-after="{{ $retryAfter }}">
                            Terlalu banyak percobaan masuk. Silakan tunggu 1 menit (<span data-rate-limit-seconds>{{ $retryAfter }}</span> detik) sebelum mencoba lagi.
                        </div>
                    </div>
                @elseif (! $isForgot && isset($errors) && $errors->any())
                    <div class="animation" style="--i: 5; --j: 26">
                        <div class="error-msg" role="alert">{{ $errors->first() }}</div>
                    </div>
                @endif

                @if (! $isForgot && session('success'))<!-- KUNCI -->
                    <div class="animation" style="--i: 5; --j: 26">
                        <div class="success-msg" role="status">{{ session('success') }}</div>
                    </div>
                @endif

                <div class="loreg-link animation" style="--i: 5; --j: 26">
                    <p><a href="{{ route('password.request') }}" data-auth-panel="forgot">Lupa kata sandi?</a></p>
                </div>
            </form>
        </div>

        <div class="info-text login">
            <h2 class="animation" style="--i: 0; --j: 20">Selamat Datang!</h2>
            <p class="animation" style="--i: 1; --j: 21">Masuk untuk mengakses {{ $appName }}.</p>
        </div>

        <div class="form-box forgot" @if (! $isForgot) inert @endif>
            <h2 class="animation" style="--i: 17; --j: 0">Lupa Kata Sandi</h2>
            <p class="form-subtitle">{{ $appName }}</p>

            <form id="forgotForm" action="{{ route('password.email') }}" method="post">
                @csrf

                <div class="input-box animation" style="--i: 18; --j: 1">
                    <input type="email" id="forgot-email" name="email" value="{{ $isForgot ? old('email', $forgotRateLimited ? request()->input('email') : '') : '' }}"
                           placeholder=" " autocomplete="email" required @if ($isForgot && ! $forgotRateLimited) autofocus @endif @disabled($forgotRateLimited)>
                    <label for="forgot-email">Email</label>
                    <i class="bi bi-envelope"></i>
                </div>

                <button type="submit" class="btn animation" style="--i: 19; --j: 2" @disabled($forgotRateLimited)>Kirim Tautan</button>

                @if ($forgotRateLimited)
                    <div class="animation" style="--i: 20; --j: 3">
                        <div class="error-msg rate-limit-msg" role="alert" data-rate-limit-box data-retry-after="{{ $retryAfter }}">
                            Terlalu banyak percobaan. Silakan tunggu 1 menit (<span data-rate-limit-seconds>{{ $retryAfter }}</span> detik) sebelum mencoba lagi.
                        </div>
                    </div>
                @elseif ($isForgot && isset($errors) && $errors->any())
                    <div class="animation" style="--i: 20; --j: 3">
                        <div class="error-msg" role="alert">{{ $errors->first() }}</div>
                    </div>
                @endif

                @if ($isForgot && session('status'))<!-- KUNCI -->
                    <div class="animation" style="--i: 20; --j: 3">
                        <div class="success-msg" role="status">{{ session('status') }}</div>
                    </div>
                @endif

                <div class="loreg-link animation" style="--i: 20; --j: 3">
                    <p><a href="{{ route('login') }}" data-auth-panel="login">Kembali ke login</a></p>
                </div>
            </form>
        </div>

        <div class="info-text forgot">
            <h2 class="animation" style="--i: 17; --j: 0">Lupa Kata Sandi?</h2>
            <p class="animation" style="--i: 18; --j: 1">Masukkan email akunmu, kami kirim tautan untuk mengatur ulang kata sandi.</p>
        </div>
    </div>

    <script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}" defer></script>
</body>
</html>
