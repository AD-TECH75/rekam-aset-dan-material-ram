<?php

namespace App\Observers;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Arr;

class UserObserver
{
    public function __construct(private ActivityLogger $logger) {}

    public static function labelFor(User $user): string
    {
        return "{$user->name} ({$user->email})";
    }

    public function created(User $user): void
    {
        $changes = [
            'name' => ['old' => null, 'new' => $user->name],
            'email' => ['old' => null, 'new' => $user->email],
            'role' => ['old' => null, 'new' => $this->roleLabel($user->role)],
        ];

        if ($user->avatar_url !== null && $user->avatar_url !== '') {
            $changes['avatar_url'] = ['old' => null, 'new' => $user->avatar_url];
        }

        $this->logger->log(
            action: ActivityAction::Created,
            subjectType: 'user',
            subjectId: $user->id,
            subjectLabel: self::labelFor($user),
            changes: $changes,
        );
    }

    public function updated(User $user): void
    {
        if ($user->wasChanged('deleted_at')) {
            return;
        }

        $dirty = Arr::except($user->getChanges(), ActivityLogger::IGNORED_COLUMNS);
        if ($dirty === []) {
            return;
        }

        $changes = [];

        foreach ($dirty as $column => $newValue) {
            if ($column === 'password') {
                $changes['password'] = [
                    'old' => null,
                    'new' => '(diubah)',
                ];

                continue;
            }

            if (in_array($column, ActivityLogger::SECRET_COLUMNS, true)) {
                continue;
            }

            $oldValue = $user->getRawOriginal($column);

            if ($column === 'role') {
                $oldFormatted = $this->roleLabel($oldValue);
                $newFormatted = $this->roleLabel($newValue);
            } else {
                $oldFormatted = $oldValue;
                $newFormatted = $newValue;
            }

            if ($oldFormatted === $newFormatted) {
                continue;
            }

            $changes[$column] = [
                'old' => $oldFormatted,
                'new' => $newFormatted,
            ];
        }

        if ($changes === []) {
            return;
        }

        $this->logger->log(
            action: ActivityAction::Updated,
            subjectType: 'user',
            subjectId: $user->id,
            subjectLabel: self::labelFor($user),
            changes: $changes,
        );
    }

    public function deleted(User $user): void
    {
        $this->logger->log(
            action: ActivityAction::Deleted,
            subjectType: 'user',
            subjectId: $user->id,
            subjectLabel: self::labelFor($user),
        );
    }

    public function restored(User $user): void
    {
        $this->logger->log(
            action: ActivityAction::Restored,
            subjectType: 'user',
            subjectId: $user->id,
            subjectLabel: self::labelFor($user),
        );
    }

    private function roleLabel(mixed $value): ?string
    {
        if ($value instanceof UserRole) {
            return $value->label();
        }

        if ($value === null || $value === '') {
            return null;
        }

        return UserRole::tryFrom((string) $value)?->label() ?? (string) $value;
    }
}
