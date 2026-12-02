@extends('layouts.auth')

@php
    $activePanel = ($panel ?? 'login') === 'forgot' ? 'forgot' : 'login';
@endphp

@section('title', $activePanel === 'forgot' ? 'RAM - Lupa Kata Sandi' : 'RAM - Login')

@section('content')
    <div class="wrapper{{ $activePanel === 'forgot' ? ' active' : '' }}" data-login-url="{{ route('login') }}" data-forgot-url="{{ route('password.request') }}" data-login-title="RAM - Login" data-forgot-title="RAM - Lupa Kata Sandi">
        <span class="bg-animate"></span>
        <span class="bg-animate2"></span>

        <div class="form-box login"{{ $activePanel === 'forgot' ? ' inert' : '' }}>
            <h2 class="animation" style="--i: 0; --j: 21">Masuk</h2>
            <p class="form-subtitle animation" style="--i: 0; --j: 21">{{ config('app.name') }}</p>

            <form id="loginForm" action="{{ route('login.store') }}" method="post">
                @csrf

                <div class="input-box animation" style="--i: 1; --j: 22">
                    <input type="email" id="login-email" name="email" value="{{ $activePanel === 'login' ? old('email') : '' }}" placeholder=" " autocomplete="username" @if($activePanel === 'login') autofocus @endif required>
                    <label for="login-email">Email</label>
                    <i class="bi bi-envelope"></i>
                </div>

                <div class="input-box animation" style="--i: 2; --j: 23">
                    <input type="password" id="login-password" name="password" placeholder=" " autocomplete="current-password" required>
                    <label for="login-password">Kata sandi</label>
                    <i class="bi bi-lock"></i>
                </div>

                <div class="auth-options animation" style="--i: 3; --j: 24">
                    <label class="remember">
                        <input type="checkbox" name="remember" value="1">
                        Ingat saya
                    </label>
                </div>

                <button type="submit" class="btn animation" style="--i: 4; --j: 25">Masuk</button>

                <div class="loreg-link animation" style="--i: 5; --j: 26">
                    <p><a href="{{ route('password.request') }}" class="forgot-link">Lupa kata sandi?</a></p>
                </div>

                @if (session('success'))
                    <div class="success-msg" role="status">{{ session('success') }}</div>
                @endif

                @if ($activePanel === 'login' && $errors->any())
                    <div class="error-msg" role="alert">{{ $errors->first() }}</div>
                @endif
            </form>
        </div>

        <div class="info-text login">
            <h2 class="animation" style="--i: 0; --j: 20">Selamat Datang!</h2>
            <p class="animation" style="--i: 1; --j: 21">Masuk untuk mengakses {{ config('app.name') }}.</p>
        </div>

        <div class="form-box forgot"{{ $activePanel === 'login' ? ' inert' : '' }}>
            <h2 class="title-compact animation" style="--i: 17; --j: 0">Lupa Kata Sandi</h2>
            <p class="form-subtitle animation" style="--i: 17; --j: 0">{{ config('app.name') }}</p>

            <form id="forgotForm" action="{{ route('password.email') }}" method="post">
                @csrf

                <div class="input-box animation" style="--i: 18; --j: 1">
                    <input type="email" id="forgot-email" name="email" value="{{ $activePanel === 'forgot' ? old('email') : '' }}" placeholder=" " autocomplete="email" @if($activePanel === 'forgot') autofocus @endif required>
                    <label for="forgot-email">Email</label>
                    <i class="bi bi-envelope"></i>
                </div>

                <button type="submit" class="btn animation" style="--i: 19; --j: 2">Kirim Tautan</button>

                <div class="loreg-link animation" style="--i: 20; --j: 3">
                    <p><a href="{{ route('login') }}" class="login-link">Kembali ke login</a></p>
                </div>

                @if (session('forgot_success'))
                    <div class="success-msg" role="status">{{ session('forgot_success') }}</div>
                @endif

                @if ($activePanel === 'forgot' && $errors->any())
                    <div class="error-msg" role="alert">{{ $errors->first() }}</div>
                @endif
            </form>
        </div>

        <div class="info-text forgot">
            <h2 class="animation" style="--i: 17; --j: 0">Lupa Kata Sandi?</h2>
            <p class="animation" style="--i: 18; --j: 1">Masukkan email akunmu, kami kirim tautan untuk mengatur ulang kata sandi.</p>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}" defer></script>
@endpush
