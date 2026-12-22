<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\PageSpeedAudit;
use App\Services\Performance\MediaImageOptimizer;
use App\Services\Performance\PageSpeedInsightsService;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PerformanceController extends Controller
{
    public function __construct(
        private readonly MediaImageOptimizer $optimizer,
        private readonly PageSpeedInsightsService $pageSpeed,
        private readonly ActivityLogger $logger,
    ) {}

    public function images(): View
    {
        $stats = $this->optimizer->stats();

        $media = Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->latest('id')
            ->paginate(40);

        return view('admin.performance.images', [
            'media' => $media,
            'stats' => $stats,
        ]);
    }

    public function optimize(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm' => ['accepted'],
        ]);

        try {
            $result = $this->optimizer->processBatch();
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->logger->log(
            'performance.images.optimize',
            "Görsel optimizasyon: işlenen {$result['processed']}, kalan {$result['remaining']}",
        );

        $message = "İşlenen: {$result['processed']} · Atlanan: {$result['skipped']} · Hata: {$result['errors']}";
        $message .= $result['remaining'] > 0
            ? ' · Kalan var — butona tekrar basın.'
            : ' · Bu tur tamamlandı.';

        return back()->with('status', $message);
    }

    public function pagespeed(): View
    {
        $targets = $this->pageSpeed->defaultTargets();
        $latest = [];

        foreach ($targets as $target) {
            foreach (['mobile', 'desktop'] as $strategy) {
                $latest[$target['key']][$strategy] = PageSpeedAudit::query()
                    ->where('page_key', $target['key'])
                    ->where('strategy', $strategy)
                    ->latest('measured_at')
                    ->first();
            }
        }

        $history = PageSpeedAudit::query()
            ->latest('measured_at')
            ->take(20)
            ->get();

        return view('admin.performance.pagespeed', [
            'configured' => PageSpeedInsightsService::isConfigured(),
            'auditBaseUrl' => PageSpeedInsightsService::auditBaseUrl(),
            'canReachFromGoogle' => PageSpeedInsightsService::canReachFromGoogle(),
            'targets' => $targets,
            'latest' => $latest,
            'history' => $history,
        ]);
    }

    public function runPagespeed(Request $request): RedirectResponse
    {
        if (! PageSpeedInsightsService::isConfigured()) {
            return back()->with('error', 'PAGESPEED_API_KEY tanımlı değil.');
        }

        if (! PageSpeedInsightsService::canReachFromGoogle()) {
            return back()->with(
                'error',
                'Google localhost adresine erişemez. .env içinde PAGESPEED_AUDIT_BASE_URL olarak canlı site adresini girin (ör. https://site-adresiniz.com).'
            );
        }

        $data = $request->validate([
            'page_key' => ['nullable', 'string', 'max:64'],
            'strategy' => ['required', 'in:mobile,desktop,both'],
            'url' => ['nullable', 'url', 'max:500'],
        ]);

        @set_time_limit(300);

        $targets = collect($this->pageSpeed->defaultTargets());
        if (filled($data['page_key'] ?? null)) {
            $targets = $targets->where('key', $data['page_key'])->values();
        }

        if (filled($data['url'] ?? null)) {
            $targets = collect([[
                'key' => 'custom',
                'label' => 'Özel URL',
                'url' => $data['url'],
            ]]);
        }

        if ($targets->isEmpty()) {
            return back()->with('error', 'Ölçülecek sayfa yok.');
        }

        $strategies = match ($data['strategy']) {
            'mobile' => ['mobile'],
            'desktop' => ['desktop'],
            default => ['mobile', 'desktop'],
        };

        $ran = 0;
        $errors = 0;

        foreach ($targets as $target) {
            foreach ($strategies as $strategy) {
                $audit = $this->pageSpeed->auditAndStore($target, $strategy);
                if ($audit->error_message) {
                    $errors++;
                } else {
                    $ran++;
                }
            }
        }

        $this->logger->log('performance.pagespeed', "PageSpeed ölçümü: {$ran} başarılı, {$errors} hata");

        return back()->with(
            'status',
            "Ölçüm tamamlandı: {$ran} başarılı".($errors > 0 ? ", {$errors} hata" : '').'.'
        );
    }
}
