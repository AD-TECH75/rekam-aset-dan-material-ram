<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Observers\UserObserver;
use App\Services\ActivityLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function __construct(private ActivityLogger $activityLogger) {}

    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $resetUser = null;

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$resetUser): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->saveQuietly();

                $resetUser = $user;

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            if ($resetUser instanceof User) {
                $this->activityLogger->logSafely(
                    action: ActivityAction::PasswordReset,
                    subjectType: 'user',
                    subjectId: $resetUser->id,
                    subjectLabel: UserObserver::labelFor($resetUser),
                    changes: null,
                    actor: $resetUser,
                );
            }

            return redirect()->route('login')
                ->with('success', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.');
        }

        return redirect()
            ->route('password.reset', [
                'token' => $request->validated('token'),
                'email' => $request->validated('email'),
            ])
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
            ]);
    }
}
