<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()
            ->with('user')
            ->when($request->string('event')->trim()->value(), fn ($query, string $event) => $query->where('event', $event))
            ->when($request->string('q')->trim()->value(), function ($query, string $term): void {
                $query->where(function ($q) use ($term): void {
                    $q->where('description', 'like', "%{$term}%")
                        ->orWhere('user_name', 'like', "%{$term}%");
                });
            })
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.activity-logs.index', [
            'logs' => $logs,
            'events' => ActivityLog::query()
                ->distinct()
                ->orderBy('event')
                ->pluck('event'),
        ]);
    }
}
