@extends('layouts.auth')

@section('title', 'RAM - Login')

@section('form')
    <h2>Masuk</h2>
    <p class="form-subtitle">{{ config('app.name') }}</p>

    <form id="loginForm" action="{{ route('login.store') }}" method="post">
        @csrf

        <div class="input-box">
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder=" " autocomplete="username" autofocus required>
            <label for="email">Email</label>
            <i class="bi bi-envelope"></i>
        </div>

        <div class="input-box">
            <input type="password" id="password" name="password" placeholder=" " autocomplete="current-password" required>
            <label for="password">Kata sandi</label>
            <i class="bi bi-lock"></i>
        </div>

        <div class="auth-options">
            <label class="remember">
                <input type="checkbox" name="remember" value="1">
                Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="auth-link">Lupa kata sandi?</a>
        </div>

        <button type="submit" class="btn">Masuk</button>

        @if (session('success'))
            <div class="success-msg" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="error-msg" role="alert">{{ $errors->first() }}</div>
        @endif
    </form>
@endsection

@section('info')
    <h2>Selamat Datang!</h2>
    <p>Masuk untuk mengakses {{ config('app.name') }}.</p>
@endsection
