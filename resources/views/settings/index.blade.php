@extends('layouts.app')

@section('title', 'Pengaturan')

@section('page_content')
    <div class="row">
        <div class="col-lg-6">
            <div class="card card-primary card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-person-circle me-1"></i> Profil</h3>
                </div>
                <form action="{{ route('settings.profile.update') }}" method="post">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            @include('partials.avatar', ['user' => $user, 'size' => 72])
                            <div>
                                <div class="fw-semibold">{{ $user->name }}</div>
                                <div class="small text-body-secondary">
                                    Peran: {{ $user->role->label() }} (hanya Admin yang dapat mengubah)
                                </div>
                                <div class="small text-body-secondary">
                                    {{ $user->avatar_url ? 'Foto dari tautan' : 'Foto bawaan (huruf pertama nama)' }}
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label">Nama</label>
                            <input type="text" id="name" name="name" maxlength="255" required
                                   value="{{ old('name', $user->name) }}"
                                   class="form-control @error('name', 'profile') is-invalid @enderror">
                            @error('name', 'profile')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="avatar_url" class="form-label">
                                Tautan foto profil <small class="text-body-secondary">(opsional)</small>
                            </label>
                            <input type="url" id="avatar_url" name="avatar_url" maxlength="500"
                                   placeholder="https://contoh.com/foto-saya.jpg"
                                   value="{{ old('avatar_url', $user->avatar_url) }}"
                                   class="form-control @error('avatar_url', 'profile') is-invalid @enderror">
                            <div class="form-text">
                                Tempel tautan langsung ke gambar yang diawali https://, misalnya
                                https://github.com/USERNAME.png. Kosongkan untuk memakai foto bawaan.
                                Gambar tidak diunggah ke server ini.
                            </div>
                            @error('avatar_url', 'profile')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-floppy me-1"></i> Simpan
                        </button>
                        @if ($user->avatar_url)
                            <button type="submit" form="reset-avatar-form" class="btn btn-outline-secondary" formnovalidate>
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan ke foto bawaan
                            </button>
                        @endif
                    </div>
                </form>

                @if ($user->avatar_url)
                    <form id="reset-avatar-form" action="{{ route('settings.avatar.reset') }}" method="post" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-warning card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-envelope me-1"></i> Email</h3>
                </div>
                <form action="{{ route('settings.email.update') }}" method="post">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" maxlength="255" required
                                   autocomplete="email"
                                   value="{{ old('email', $user->email) }}"
                                   class="form-control @error('email', 'email') is-invalid @enderror">
                            @error('email', 'email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email_current_password" class="form-label">Kata sandi saat ini</label>
                            <input type="password" id="email_current_password" name="current_password" required
                                   autocomplete="current-password"
                                   class="form-control @error('current_password', 'email') is-invalid @enderror">
                            @error('current_password', 'email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-floppy me-1"></i> Simpan Email
                        </button>
                    </div>
                </form>
            </div>

            <div class="card card-danger card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-shield-lock me-1"></i> Kata Sandi</h3>
                </div>
                <form action="{{ route('settings.password.update') }}" method="post">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="password_current_password" class="form-label">Kata sandi saat ini</label>
                            <input type="password" id="password_current_password" name="current_password" required
                                   autocomplete="current-password"
                                   class="form-control @error('current_password', 'password') is-invalid @enderror">
                            @error('current_password', 'password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Kata sandi baru</label>
                            <input type="password" id="password" name="password" required minlength="8"
                                   autocomplete="new-password"
                                   class="form-control @error('password', 'password') is-invalid @enderror">
                            @error('password', 'password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Konfirmasi kata sandi baru</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required
                                   autocomplete="new-password" class="form-control">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-floppy me-1"></i> Simpan Kata Sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop
