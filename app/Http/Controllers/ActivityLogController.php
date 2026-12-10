<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isOwner(), 403);

        $activities = Activity::with('causer')
            ->when($request->filled('causer_id'), fn ($q) => $q->where('causer_id', $request->integer('causer_id')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->string('event')))
            ->when($request->filled('date'), function ($q) use ($request): void {
                try {
                    $day = Carbon::parse((string) $request->string('date'));
                    $q->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
                } catch (\Throwable) {
                    // Ignore malformed date filter
                }
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('activity-logs.index', compact('activities', 'users'));
    }
}
