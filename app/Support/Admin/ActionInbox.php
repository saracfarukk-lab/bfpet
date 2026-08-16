<?php

declare(strict_types=1);

namespace App\Support\Admin;

use App\Enums\DispatchStatus;
use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Enums\ReturnStatus;
use App\Enums\StockStatus;
use App\Enums\SyncStatus;
use App\Models\BulkQuote;
use App\Models\Cart;
use App\Models\CommonPanelDispatch;
use App\Models\ContactInquiry;
use App\Models\IntegrationLog;
use App\Models\MarketplaceProduct;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Support\Auth\Permissions;

/**
 * Dashboard Action Inbox — “şimdi neye müdahale etmeliyim?” sinyalleri.
 * Bildirim (Telegram) değil; tıklanabilir operasyon görevleri.
 */
final class ActionInbox
{
    /**
     * @return list<array{
     *     key: string,
     *     severity: 'critical'|'high'|'medium',
     *     title: string,
     *     detail: string,
     *     count: int,
     *     url: string,
     * }>
     */
    public function for(User $user): array
    {
        $items = [];

        if ($user->hasPermission(Permissions::ORDERS_VIEW)) {
            $pending = Order::query()->where('status', OrderStatus::Pending)->count();
            if ($pending > 0) {
                $items[] = $this->item(
                    'orders_pending',
                    'high',
                    'Ödeme bekleyen sipariş',
                    'Müşteri ödemesi tamamlanmamış.',
                    $pending,
                    route('admin.orders.index', ['status' => OrderStatus::Pending->value]),
                );
            }

            $processing = Order::query()->where('status', OrderStatus::Processing)->count();
            if ($processing > 0) {
                $items[] = $this->item(
                    'orders_processing',
                    'high',
                    'Hazırlanacak sipariş',
                    'Depo / kargo operasyonu bekliyor.',
                    $processing,
                    route('admin.orders.index', ['status' => OrderStatus::Processing->value]),
                );
            }

            $openReturns = OrderReturn::query()
                ->whereIn('status', [
                    ReturnStatus::Requested->value,
                    ReturnStatus::Approved->value,
                    ReturnStatus::Received->value,
                ])
                ->count();
            if ($openReturns > 0) {
                $items[] = $this->item(
                    'returns_open',
                    'high',
                    'Açık iade talebi',
                    'Onay, ürün kabulü veya iade tamamlaması bekliyor.',
                    $openReturns,
                    route('admin.returns.index'),
                );
            }

            $failedOrders = Order::query()->where('status', OrderStatus::Failed)->count();
            if ($failedOrders > 0) {
                $items[] = $this->item(
                    'orders_failed',
                    'critical',
                    'Başarısız sipariş',
                    'Ödeme veya checkout başarısız.',
                    $failedOrders,
                    route('admin.orders.index', ['status' => OrderStatus::Failed->value]),
                );
            }

            $abandoned = Cart::query()
                ->whereHas('items')
                ->where('last_activity_at', '<', now()->subHours(2))
                ->count();
            if ($abandoned > 0) {
                $items[] = $this->item(
                    'carts_abandoned',
                    'medium',
                    'Terk edilen sepet',
                    '2 saatten uzun süredir güncellenmeyen sepetler.',
                    $abandoned,
                    route('admin.analytics.abandoned-carts'),
                );
            }
        }

        if ($user->hasPermission(Permissions::PAYMENTS_MANAGE)) {
            $failedPayments = Payment::query()
                ->where('status', PaymentStatus::Failed)
                ->where('created_at', '>=', now()->subDays(14))
                ->count();
            if ($failedPayments > 0) {
                $items[] = $this->item(
                    'payments_failed',
                    'critical',
                    'Başarısız ödeme',
                    'Son 14 günde başarısız tahsilat.',
                    $failedPayments,
                    route('admin.payments.index'),
                );
            }
        }

        if ($user->hasPermission(Permissions::PRODUCTS_VIEW) || $user->hasPermission(Permissions::INVENTORY_MANAGE)) {
            $outOfStock = Product::query()
                ->where('manage_stock', true)
                ->where(function ($q): void {
                    $q->where('stock_quantity', '<=', 0)
                        ->orWhere('stock_status', StockStatus::OutOfStock);
                })
                ->count();
            $lowStock = Product::query()
                ->where('manage_stock', true)
                ->whereNotNull('low_stock_threshold')
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->where('stock_quantity', '>', 0)
                ->count();
            $stockRisk = $outOfStock + $lowStock;
            if ($stockRisk > 0) {
                $items[] = $this->item(
                    'stock_risk',
                    $outOfStock > 0 ? 'critical' : 'high',
                    'Stok riski',
                    "{$outOfStock} tükendi · {$lowStock} kritik eşik.",
                    $stockRisk,
                    route('admin.products.index', ['low_stock' => 1]),
                );
            }
        }

        if ($user->hasPermission(Permissions::QUOTES_MANAGE)) {
            $contacts = ContactInquiry::query()->where('status', InquiryStatus::New)->count();
            if ($contacts > 0) {
                $items[] = $this->item(
                    'contacts_new',
                    'high',
                    'Yeni iletişim mesajı',
                    'Yanıt bekleyen form kayıtları.',
                    $contacts,
                    route('admin.contact-messages.index'),
                );
            }

            $quotes = BulkQuote::query()->where('status', QuoteStatus::New)->count();
            if ($quotes > 0) {
                $items[] = $this->item(
                    'quotes_new',
                    'medium',
                    'Yeni toplu alım teklifi',
                    'Kurumsal teklif talepleri.',
                    $quotes,
                    route('admin.quotes.index'),
                );
            }
        }

        if ($user->hasPermission(Permissions::REVIEWS_MANAGE)) {
            $reviews = ProductReview::query()->where('approved', false)->count();
            if ($reviews > 0) {
                $items[] = $this->item(
                    'reviews_pending',
                    'medium',
                    'Onay bekleyen yorum',
                    'Moderasyon kuyruğu.',
                    $reviews,
                    route('admin.reviews.index'),
                );
            }
        }

        if ($user->hasPermission(Permissions::MARKETPLACE_VIEW)) {
            $mpErrors = MarketplaceProduct::query()->where('status', SyncStatus::Error)->count();
            if ($mpErrors > 0) {
                $items[] = $this->item(
                    'marketplace_errors',
                    'critical',
                    'Pazaryeri senkron hatası',
                    'Ürün gönderimi / eşleme hatası.',
                    $mpErrors,
                    route('admin.marketplace.queue', ['status' => SyncStatus::Error->value]),
                );
            }

            $mpPending = MarketplaceProduct::query()->where('status', SyncStatus::Pending)->count();
            if ($mpPending > 0) {
                $items[] = $this->item(
                    'marketplace_pending',
                    'high',
                    'Pazaryeri sonuç bekliyor',
                    'Asenkron iş sonucu veya retry.',
                    $mpPending,
                    route('admin.marketplace.queue', ['status' => SyncStatus::Pending->value]),
                );
            }

            $logErrors = IntegrationLog::query()
                ->where('level', 'error')
                ->where('created_at', '>=', now()->subDay())
                ->count();
            if ($logErrors > 0) {
                $items[] = $this->item(
                    'integration_logs',
                    'high',
                    'Entegrasyon hata logu',
                    'Son 24 saatte error seviyesinde kayıt.',
                    $logErrors,
                    route('admin.marketplace.logs', ['level' => 'error']),
                );
            }
        }

        if ($user->hasPermission(Permissions::COMMON_PANEL_VIEW)) {
            $dispatchFailed = CommonPanelDispatch::query()
                ->where('status', DispatchStatus::Failed)
                ->count();
            if ($dispatchFailed > 0) {
                $items[] = $this->item(
                    'common_panel_failed',
                    'critical',
                    'Ortak Panel gönderim hatası',
                    'Başarısız sipariş aktarımı.',
                    $dispatchFailed,
                    route('admin.common-panel.index'),
                );
            }
        }

        usort($items, function (array $a, array $b): int {
            $rank = ['critical' => 0, 'high' => 1, 'medium' => 2];

            return ($rank[$a['severity']] <=> $rank[$b['severity']])
                ?: ($b['count'] <=> $a['count']);
        });

        return $items;
    }

    /**
     * @return array{
     *     key: string,
     *     severity: 'critical'|'high'|'medium',
     *     title: string,
     *     detail: string,
     *     count: int,
     *     url: string,
     * }
     */
    private function item(
        string $key,
        string $severity,
        string $title,
        string $detail,
        int $count,
        string $url,
    ): array {
        return [
            'key' => $key,
            'severity' => $severity,
            'title' => $title,
            'detail' => $detail,
            'count' => $count,
            'url' => $url,
        ];
    }
}
