@extends('adminlte::auth.auth-page', ['auth_type' => 'login'])

@section('title', 'Masuk')

@section('auth_header', 'Masuk untuk memulai sesi Anda')

@section('auth_body')
<form action="{{ route('login.store') }}" method="post">
    @csrf

    <div class="input-group mb-3">
        <input type="email" name="email" value="{{ old('email') }}"
            class="form-control @error('email') is-invalid @enderror" placeholder="Email" autofocus required>
        <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-envelope"></span></div>
        </div>
        @error('email')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <div class="input-group mb-3">
        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
            placeholder="Kata sandi" required>
        <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-lock"></span></div>
        </div>
        @error('password')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <div class="custom-control custom-checkbox mb-3">
        <input type="checkbox" class="custom-control-input" id="remember" name="remember" value="1">
        <label class="custom-control-label" for="remember">Ingat saya</label>
    </div>

    <button type="submit" class="btn btn-primary btn-block">
        <span class="fas fa-sign-in-alt"></span> Masuk
    </button>
</form>
@stop
