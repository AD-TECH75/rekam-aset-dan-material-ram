<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Throwable;

class ActivityLogger
{
    /**
     * Kolom teknis yang tidak pernah dicatat dalam ringkasan perubahan.
     *
     * @var list<string>
     */
    public const IGNORED_COLUMNS = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
        'remember_token',
        'email_verified_at',
    ];

    /**
     * Kolom rahasia yang nilainya tidak boleh disimpan ke log.
     *
     * @var list<string>
     */
    public const SECRET_COLUMNS = [
        'password',
        'remember_token',
        'token',
        'reset_token',
    ];

    /**
     * Catat aktivitas secara sinkron pada koneksi transaksi aktif.
     *
     * @param  array<string, array{old: mixed, new: mixed}>|null  $changes
     */
    public function log(
        ActivityAction $action,
        string $subjectType,
        ?int $subjectId,
        string $subjectLabel,
        ?array $changes = null,
        ?User $actor = null,
    ): ActivityLog {
        $resolvedActor = $actor ?? auth()->user();

        if (! $resolvedActor instanceof User) {
            $resolvedActor = null;
        }

        return ActivityLog::create([
            'user_id' => $resolvedActor?->id,
            'actor_name' => $resolvedActor?->name ?? 'Sistem',
            'actor_role' => $resolvedActor?->role?->value,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'changes' => $changes ?: null,
            'ip_address' => $this->resolveIpAddress(),
        ]);
    }

    /**
     * Catat aktivitas di luar transaksi tanpa menggagalkan alur utama bila penulisan log gagal.
     *
     * @param  array<string, array{old: mixed, new: mixed}>|null  $changes
     */
    public function logSafely(
        ActivityAction $action,
        string $subjectType,
        ?int $subjectId,
        string $subjectLabel,
        ?array $changes = null,
        ?User $actor = null,
    ): ?ActivityLog {
        try {
            return $this->log(
                action: $action,
                subjectType: $subjectType,
                subjectId: $subjectId,
                subjectLabel: $subjectLabel,
                changes: $changes,
                actor: $actor,
            );
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function resolveIpAddress(): ?string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        if (app()->runningUnitTests() && $request->route() === null) {
            return null;
        }

        return $request->ip();
    }
}
