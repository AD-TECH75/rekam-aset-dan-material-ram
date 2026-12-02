@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('page_header')
<h1>Log Aktivitas</h1>
@stop

@section('page_content')
<div class="card card-outline card-primary mb-3">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-funnel"></i> Filter Log Aktivitas</h3>
    </div>
    <form action="{{ route('activity-logs.index') }}" method="get">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-3">
                    <label for="f_user_id" class="form-label">Pengguna</label>
                    <select id="f_user_id" name="user_id" class="form-select">
                        <option value="">Semua pengguna</option>
                        @foreach ($users as $userItem)
                            <option value="{{ $userItem->id }}" @selected(($filters['user_id'] ?? null) == $userItem->id)>
                                {{ $userItem->name }} ({{ $userItem->email }})@if ($userItem->trashed()) - Nonaktif @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="f_action" class="form-label">Aksi</label>
                    <select id="f_action" name="action" class="form-select">
                        <option value="">Semua aksi</option>
                        @foreach ($actions as $actionItem)
                            <option value="{{ $actionItem->value }}" @selected(($filters['action'] ?? null) === $actionItem->value)>
                                {{ $actionItem->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="f_subject_type" class="form-label">Objek</label>
                    <select id="f_subject_type" name="subject_type" class="form-select">
                        <option value="">Semua objek</option>
                        @foreach ($subjectLabels as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected(($filters['subject_type'] ?? null) === $typeKey)>
                                {{ $typeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="f_tanggal_dari" class="form-label">Dari Tanggal</label>
                    <input type="date" id="f_tanggal_dari" name="tanggal_dari" class="form-control" value="{{ $filters['tanggal_dari'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label for="f_tanggal_sampai" class="form-label">Sampai Tanggal</label>
                    <input type="date" id="f_tanggal_sampai" name="tanggal_sampai" class="form-control" value="{{ $filters['tanggal_sampai'] ?? '' }}">
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Terapkan</button>
            <a href="{{ route('activity-logs.index') }}" class="btn btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-clock-history"></i> Riwayat Aktivitas Sistem</h3>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover align-top mb-0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Objek</th>
                    <th>Perubahan</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $changeLines = $log->formattedChanges();
                        $roleLabel = $log->actor_role ? (\App\Enums\UserRole::tryFrom($log->actor_role)?->label() ?? $log->actor_role) : null;
                    @endphp
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>
                            {{ $log->actor_name }}
                            @if ($roleLabel)
                                <span class="badge text-bg-light border ms-1">{{ $roleLabel }}</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <span class="badge {{ $log->action->badgeClass() }}">{{ $log->action->label() }}</span>
                        </td>
                        <td>
                            <span class="badge text-bg-light border me-1">{{ \App\Models\ActivityLog::subjectLabel($log->subject_type) }}</span>
                            {{ $log->subject_label }}
                        </td>
                        <td>
                            @if ($changeLines === [])
                                <span class="text-muted">-</span>
                            @elseif (count($changeLines) <= 3)
                                <ul class="list-unstyled mb-0 small">
                                    @foreach ($changeLines as $line)
                                        <li>{{ $line }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <ul class="list-unstyled mb-0 small">
                                    @foreach (array_slice($changeLines, 0, 3) as $line)
                                        <li>{{ $line }}</li>
                                    @endforeach
                                </ul>
                                <button class="btn btn-link btn-sm p-0 mt-1 text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#changes-{{ $log->id }}" aria-expanded="false" aria-controls="changes-{{ $log->id }}">
                                    <i class="bi bi-chevron-down"></i> {{ count($changeLines) - 3 }} perubahan lainnya
                                </button>
                                <div class="collapse mt-1" id="changes-{{ $log->id }}">
                                    <ul class="list-unstyled mb-0 small">
                                        @foreach (array_slice($changeLines, 3) as $line)
                                            <li>{{ $line }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada log aktivitas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        <div class="card-footer clearfix">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@stop
