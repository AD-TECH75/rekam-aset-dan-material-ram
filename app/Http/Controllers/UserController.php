<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Observers\UserObserver;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private ActivityLogger $activityLogger) {}

    public function index(): View
    {
        $users = User::query()->orderBy('name')->paginate(10);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.create', ['user' => new User]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::forceCreate([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRole::from($data['role']),
            'email_verified_at' => now(),
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        // Admin tidak bisa mengubah perannya sendiri
        if (! $user->is($request->user())) {
            $attributes['role'] = UserRole::from($data['role']);
        }

        // Password hanya diubah jika diisi
        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        $user->forceFill($attributes)->save();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->delete(); // soft delete: akun tidak bisa login lagi

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil dinonaktifkan.');
    }

    public function resetAvatar(User $user): RedirectResponse
    {
        $oldAvatar = $user->avatar_url;

        DB::transaction(function () use ($user, $oldAvatar): void {
            $user->forceFill(['avatar_url' => null])->saveQuietly();

            $changes = $oldAvatar !== null
                ? ['avatar_url' => ['old' => $oldAvatar, 'new' => null]]
                : null;

            $this->activityLogger->log(
                action: ActivityAction::AvatarReset,
                subjectType: 'user',
                subjectId: $user->id,
                subjectLabel: UserObserver::labelFor($user),
                changes: $changes,
            );
        });

        return redirect()->route('users.index')
            ->with('success', "Foto profil {$user->name} dikembalikan ke bawaan.");
    }
}
