<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdateEmailRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        return view('settings.index', ['user' => $request->user()]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $request->user()->forceFill([
            'name' => $data['name'],
            'avatar_url' => $data['avatar_url'] ?? null,
        ])->save();

        return redirect()->route('settings.index')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function updateEmail(UpdateEmailRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'email' => $request->validated('email'),
        ])->save();

        return redirect()->route('settings.index')
            ->with('success', 'Email berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('settings.index')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function resetAvatar(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['avatar_url' => null])->save();

        return redirect()->route('settings.index')
            ->with('success', 'Foto profil dikembalikan ke bawaan.');
    }
}
