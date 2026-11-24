<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('ram.admin.email');
        $password = config('ram.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('ADMIN_EMAIL dan ADMIN_PASSWORD wajib diisi di file .env.');
        }

        $admin = User::withTrashed()->firstOrNew(['email' => $email]);

        // Password hanya diisi saat akun baru dibuat, agar seeder ulang tidak menimpa password yang sudah diganti
        if (! $admin->exists) {
            $admin->password = Hash::make($password);
        }

        // Pastikan akun admin awal selalu aktif dan berperan admin
        $admin->forceFill([
            'name' => config('ram.admin.name'),
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'deleted_at' => null,
        ])->save();
    }
}
