<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Enums\ProductStatus;
use App\Enums\SyncStatus;
use App\Models\IntegrationLog;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\DB;

/**
 * Pazaryeri sync health / kuyruk özeti (panel operasyon merkezi).
 */
final class MarketplaceHealth
{
    public function __construct(
        private readonly LiveWriteGuard $guard,
    ) {}

    /**
     * @return array{
     *     live: bool,
     *     by_status: array<string, int>,
     *     awaiting: int,
     *     error: int,
     *     pending: int,
     *     ready: int,
     *     sent: int,
     *     unmatched: int,
     *     log_errors_24h: int,
     *     account_warnings: list<array{id: int, label: string, issue: string, url: string}>,
     *     by_channel: list<array{marketplace: string, label: string, error: int, pending: int, sent: int, ready: int}>,
     * }
     */
    public function snapshot(): array
    {
        $raw = MarketplaceProduct::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $byStatus = [];
        foreach (SyncStatus::cases() as $status) {
            $byStatus[$status->value] = (int) ($raw[$status->value] ?? 0);
        }

        $channelRows = [];
        foreach (Marketplace::cases() as $marketplace) {
            if (! $marketplace->supportsProductApi()) {
                continue;
            }

            $channelRows[] = [
                'marketplace' => $marketplace->value,
                'label' => $marketplace->label(),
                'error' => MarketplaceProduct::query()
                    ->where('marketplace', $marketplace)
                    ->where('status', SyncStatus::Error)
                    ->count(),
                'pending' => MarketplaceProduct::query()
                    ->where('marketplace', $marketplace)
                    ->where('status', SyncStatus::Pending)
                    ->count(),
                'sent' => MarketplaceProduct::query()
                    ->where('marketplace', $marketplace)
                    ->where('status', SyncStatus::Sent)
                    ->count(),
                'ready' => MarketplaceProduct::query()
                    ->where('marketplace', $marketplace)
                    ->where('status', SyncStatus::None)
                    ->count(),
            ];
        }

        $warnings = [];
        foreach (MarketplaceAccount::query()->orderBy('id')->get() as $account) {
            if (! $account->is_active) {
                continue;
            }

            if (! $account->hasCredentials()) {
                $warnings[] = [
                    'id' => $account->id,
                    'label' => $account->label,
                    'issue' => 'Aktif hesap, kimlik bilgisi eksik',
                    'url' => route('admin.marketplace.edit', $account),
                ];
            }
        }

        $unmatched = Product::query()
            ->where('status', ProductStatus::Published)
            ->whereDoesntHave('marketplaceStates')
            ->count();

        return [
            'live' => $this->guard->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
            'by_status' => $byStatus,
            'awaiting' => MarketplaceProduct::query()->awaitingResolution()->count(),
            'error' => $byStatus[SyncStatus::Error->value] ?? 0,
            'pending' => $byStatus[SyncStatus::Pending->value] ?? 0,
            'ready' => $byStatus[SyncStatus::None->value] ?? 0,
            'sent' => $byStatus[SyncStatus::Sent->value] ?? 0,
            'unmatched' => $unmatched,
            'log_errors_24h' => IntegrationLog::query()
                ->whereIn('channel', array_map(fn (Marketplace $m) => $m->value, Marketplace::cases()))
                ->where('level', 'error')
                ->where('created_at', '>=', now()->subDay())
                ->count(),
            'account_warnings' => $warnings,
            'by_channel' => $channelRows,
        ];
    }
}
