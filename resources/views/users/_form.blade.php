@php($isSelf = $user->exists && $user->is(auth()->user()))

<div class="form-group">
    <label for="name">Nama</label>
    <input type="text" id="name" name="name" maxlength="255" required value="{{ old('name', $user->name) }}"
        class="form-control @error('name') is-invalid @enderror">
    @error('name')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="255" required value="{{ old('email', $user->email) }}"
        class="form-control @error('email') is-invalid @enderror">
    @error('email')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="role">Peran</label>
    @php($currentRole = old('role', $user->role?->value ?? 'viewer'))
    <select id="role" name="role" @required(!$isSelf) @disabled($isSelf)
        class="form-control @error('role') is-invalid @enderror">
        @foreach (App\Enums\UserRole::cases() as $role)
            <option value="{{ $role->value }}" @selected($currentRole === $role->value)>{{ $role->label() }}</option>
        @endforeach
    </select>
    @if ($isSelf)
        <small class="text-muted">Anda tidak dapat mengubah peran akun sendiri.</small>
    @endif
    @error('role')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="password">Kata Sandi</label>
    <input type="password" id="password" name="password" autocomplete="new-password" @required(!$user->exists)
        class="form-control @error('password') is-invalid @enderror">
    @if ($user->exists)
        <small class="text-muted">Kosongkan jika tidak ingin mengubah kata sandi.</small>
    @endif
    @error('password')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="password_confirmation">Konfirmasi Kata Sandi</label>
    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
        @required(!$user->exists) class="form-control">
</div>
