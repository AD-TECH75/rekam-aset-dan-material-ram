<?php

namespace App\Enums;

enum ActivityAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Restored = 'restored';
    case Login = 'login';
    case Logout = 'logout';
    case Exported = 'exported';
    case PasswordReset = 'password_reset';
    case AvatarReset = 'avatar_reset';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Menambah',
            self::Updated => 'Mengubah',
            self::Deleted => 'Menghapus',
            self::Restored => 'Memulihkan',
            self::Login => 'Masuk',
            self::Logout => 'Keluar',
            self::Exported => 'Mengekspor',
            self::PasswordReset => 'Reset kata sandi',
            self::AvatarReset => 'Reset foto',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Created => 'text-bg-success',
            self::Updated => 'text-bg-primary',
            self::Deleted => 'text-bg-danger',
            self::Restored => 'text-bg-info',
            self::Login, self::Logout, self::AvatarReset => 'text-bg-secondary',
            self::Exported, self::PasswordReset => 'text-bg-warning',
        };
    }
}
