@extends('layouts.auth')

@section('title', 'RAM - Reset Kata Sandi')

@section('content')
    <div class="wrapper wrapper-tall">
        <span class="bg-animate"></span>

        <div class="form-box login">
            <h2 class="title-compact">Reset Kata Sandi</h2>
            <p class="form-subtitle">{{ config('app.name') }}</p>

            <form id="resetPasswordForm" action="{{ route('password.store') }}" method="post">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="input-box">
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" placeholder=" " autocomplete="username" readonly required>
                    <label for="email">Email</label>
                    <i class="bi bi-envelope"></i>
                </div>

                <div class="input-box">
                    <input type="password" id="password" name="password" placeholder=" " autocomplete="new-password" autofocus required>
                    <label for="password">Kata sandi baru</label>
                    <i class="bi bi-lock"></i>
                </div>

                <div class="input-box">
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder=" " autocomplete="new-password" required>
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <i class="bi bi-shield-lock"></i>
                </div>

                <button type="submit" class="btn">Atur Ulang Kata Sandi</button>

                @if ($errors->any())
                    <div class="error-msg" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="auth-footer">
                    <a href="{{ route('password.request') }}" class="auth-link">Minta tautan baru</a>
                </div>
            </form>
        </div>

        <div class="info-text login">
            <h2>Atur Ulang Kata Sandi</h2>
            <p>Buat kata sandi baru minimal 8 karakter untuk akun {{ config('app.name') }} Anda.</p>
        </div>
    </div>
@endsection
