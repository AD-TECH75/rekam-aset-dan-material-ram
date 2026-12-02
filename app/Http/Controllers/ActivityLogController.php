<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\ActivityLogFilterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(ActivityLogFilterRequest $request): View
    {
        $filters = $request->validated();

        $logs = ActivityLog::query()
            ->filter($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('activity-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::withTrashed()->orderBy('name')->get(['id', 'name', 'email', 'deleted_at']),
            'actions' => ActivityAction::cases(),
            'subjectLabels' => ActivityLog::SUBJECT_LABELS,
        ]);
    }
}
