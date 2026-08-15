<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SearchLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SearchAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $terms = SearchLog::query()
            ->select('term', DB::raw('COUNT(*) as hits'), DB::raw('AVG(results_count) as avg_results'))
            ->groupBy('term')
            ->orderByDesc('hits')
            ->limit(100)
            ->get();

        $recent = SearchLog::query()->latest('id')->limit(50)->get();

        return view('admin.analytics.search', compact('terms', 'recent'));
    }
}
