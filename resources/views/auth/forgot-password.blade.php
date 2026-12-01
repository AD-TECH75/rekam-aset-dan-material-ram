@extends('layouts.auth')

@section('title', 'RAM - Lupa Kata Sandi')

@section('form')
    <h2 class="title-compact">Lupa Kata Sandi</h2>
    <p class="form-subtitle">{{ config('app.name') }}</p>

    <form id="forgotPasswordForm" action="{{ route('password.email') }}" method="post">
        @csrf

        <div class="input-box">
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder=" " autocomplete="email" autofocus required>
            <label for="email">Email</label>
            <i class="bi bi-envelope"></i>
        </div>

        <button type="submit" class="btn">Kirim Tautan</button>

        @if (session('success'))
            <div class="success-msg" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="error-msg" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="auth-footer">
            <a href="{{ route('login') }}" class="auth-link">Kembali ke halaman masuk</a>
        </div>
    </form>
@endsection

@section('info')
    <h2>Lupa Sandi?</h2>
    <p>Masukkan email terdaftar Anda untuk menerima tautan atur ulang kata sandi.</p>
@endsection
