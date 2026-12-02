@extends('layouts.auth')

@section('title', 'RAM - Reset Kata Sandi')

@section('content')
    <div class="wrapper">
        <span class="bg-animate"></span>
        <span class="bg-animate2"></span>

        <div class="form-box login">
            <h2 class="animation" style="--i: 0; --j: 21">Atur Ulang Kata Sandi</h2>
            <p class="form-subtitle">{{ config('app.name') }}</p>

            <form id="resetPasswordForm" action="{{ route('password.store') }}" method="post">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="input-box animation" style="--i: 1; --j: 22">
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" placeholder=" " autocomplete="username" readonly required>
                    <label for="email">Email</label>
                    <i class="bi bi-envelope"></i>
                </div>

                <div class="input-box animation" style="--i: 2; --j: 23">
                    <input type="password" id="password" name="password" placeholder=" " autocomplete="new-password" autofocus required>
                    <label for="password">Kata sandi baru</label>
                    <i class="bi bi-lock"></i>
                </div>

                <div class="input-box animation" style="--i: 3; --j: 24">
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder=" " autocomplete="new-password" required>
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <i class="bi bi-shield-lock"></i>
                </div>

                <button type="submit" class="btn animation" style="--i: 4; --j: 25">Atur Ulang Kata Sandi</button>

                @if ($errors->any())
                    <div class="animation" style="--i: 5; --j: 26">
                        <div class="error-msg" role="alert">{{ $errors->first() }}</div>
                    </div>
                @endif

                <div class="loreg-link animation" style="--i: 5; --j: 26">
                    <p><a href="{{ route('password.request') }}">Minta tautan baru</a></p>
                </div>
            </form>
        </div>

        <div class="info-text login">
            <h2 class="animation" style="--i: 0; --j: 20">Atur Ulang Kata Sandi</h2>
            <p class="animation" style="--i: 1; --j: 21">Buat kata sandi baru untuk akunmu.</p>
        </div>
    </div>
@endsection