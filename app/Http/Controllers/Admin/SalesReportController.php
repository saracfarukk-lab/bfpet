<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports\SalesReportBuilder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalesReportController extends Controller
{
    public function __invoke(Request $request, SalesReportBuilder $builder): View
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'via' => ['nullable', 'string', Rule::in(array_keys(SalesReportBuilder::channelOptions()))],
        ]);

        $to = isset($data['to'])
            ? Carbon::parse($data['to'])
            : now();
        $from = isset($data['from'])
            ? Carbon::parse($data['from'])
            : $to->copy()->subDays(29);

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        // En fazla 366 gün — yanlışlıkla tüm geçmişi çekmeyi sınırla.
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(365);
        }

        $report = $builder->build($from, $to, $data['via'] ?? null);

        return view('admin.reports.sales', [
            'report' => $report,
            'channels' => SalesReportBuilder::channelOptions(),
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'via' => $data['via'] ?? '',
            ],
        ]);
    }
}
