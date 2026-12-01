<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    protected $attributes = [
        'role' => 'viewer',
    ];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public const AVATAR_COLORS = [
        '0d6efd', '6f42c1', 'd63384', 'dc3545', 'fd7e14',
        '198754', '20c997', '0aa2c0', '6610f2', '795548',
    ];

    public function avatarInitial(): string
    {
        $name = trim((string) $this->name);

        return $name === '' ? '?' : mb_strtoupper(mb_substr($name, 0, 1));
    }

    public function avatarColor(): string
    {
        $index = crc32(mb_strtolower((string) $this->email)) % count(self::AVATAR_COLORS);

        return self::AVATAR_COLORS[$index];
    }

    public function defaultAvatarUrl(int $size = 128): string
    {
        return 'https://ui-avatars.com/api/?'.http_build_query([
            'name' => $this->avatarInitial(),
            'background' => $this->avatarColor(),
            'color' => 'ffffff',
            'size' => $size,
            'length' => 1,
            'bold' => 'true',
            'format' => 'svg',
        ]);
    }

    public function avatarUrl(int $size = 128): string
    {
        // Kolom avatar_url ditambahkan di Modul 13; sebelum itu selalu memakai foto bawaan
        $custom = $this->getAttribute('avatar_url');

        return filled($custom) ? $custom : $this->defaultAvatarUrl($size);
    }
}
