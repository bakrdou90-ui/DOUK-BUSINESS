<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ActivityLog::class);

        $logs = ActivityLog::query()
            ->with('user')
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when($request->filled('subject'), fn ($q) => $q->where('subject_type', $request->string('subject')))
            ->when($request->filled('q'), fn ($q) => $q->where('subject_label', 'like', '%'.$request->string('q').'%'))
            ->latest('created_at')->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('settings.audit', [
            'logs' => $logs,
            'users' => User::whereIn('id', ActivityLog::query()->whereNotNull('user_id')->distinct()->select('user_id'))->orderBy('name')->pluck('name', 'id'),
            'subjects' => collect(trans('models'))->except('User'),
        ]);
    }
}
