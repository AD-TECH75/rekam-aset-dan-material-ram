<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Throwable;

class PasswordResetLinkController extends Controller
{
    public const GENERIC_STATUS_MESSAGE = 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi telah dikirim.';

    public function create(): View
    {
        return view('auth.login', ['panel' => 'forgot']);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('password.request')
            ->with('forgot_success', self::GENERIC_STATUS_MESSAGE);
    }
}
