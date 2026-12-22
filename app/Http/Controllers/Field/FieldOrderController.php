<?php

declare(strict_types=1);

namespace App\Http\Controllers\Field;

use App\Enums\PaymentMethod;
use App\Exceptions\CartException;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Services\Customers\CreditAccount;
use App\Services\Field\FieldCatalog;
use App\Services\Field\FieldOrderCreator;
use App\Support\Audit\ActivityLogger;
use App\Support\Auth\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FieldOrderController extends Controller
{
    public function __construct(
        private readonly FieldCatalog $catalog,
        private readonly FieldOrderCreator $orders,
        private readonly CreditAccount $credit,
        private readonly ActivityLogger $logger,
    ) {}

    public function create(Customer $customer): View
    {
        abort_if(! $customer->is_active || $customer->isRejected(), 404);

        return view('field.order', [
            'customer' => $customer,
            'canOrder' => $customer->isApproved(),
            'catalog' => $customer->isApproved() ? $this->catalog->for($customer) : ['products' => [], 'categories' => []],
            'credit' => $this->credit->hasAccount($customer) ? $this->credit->summary($customer) : null,
            'token' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:500'],
            'items.*' => ['required', 'integer', 'min:1', 'max:'.(int) config('kosar.field.max_line_quantity', 9999)],
            'payment_method' => ['required', Rule::in([PaymentMethod::OnAccount->value, PaymentMethod::FieldCollection->value])],
            'client_token' => ['required', 'uuid'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'items.required' => 'Siparişe en az bir ürün ekleyin.',
            'items.*' => 'Adetleri kontrol edin.',
            'payment_method.required' => 'Ödeme şeklini seçin.',
        ]);

        try {
            $order = $this->orders->create(
                $customer,
                $request->user(),
                $data['items'],
                PaymentMethod::from($data['payment_method']),
                $data['client_token'],
                $data['note'] ?? null,
            );
        } catch (CartException $exception) {
            return redirect()->route('field.orders.create', $customer)
                ->withErrors(['order' => $exception->getMessage()]);
        }

        $this->logger->log('field.order_created', "Saha siparişi alındı: {$order->number}", $order);

        return redirect()->route('field.orders.show', $order)->with('order_saved', true);
    }

    public function show(Request $request, Order $order): View
    {
        // Saha personeli yalnızca kendi aldığı siparişi görür.
        abort_unless(
            $order->created_via === 'field'
                && ($order->created_by_user_id === $request->user()->id
                    || $request->user()->hasPermission(Permissions::ORDERS_VIEW)),
            404,
        );

        $order->load(['items.product.media', 'items.variation.image', 'customer']);

        return view('field.order-show', [
            'order' => $order,
            'whatsappUrl' => $this->whatsappUrl($order),
        ]);
    }

    /**
     * Müşteriye gönderilecek hazır özet; mesajı personel kendisi gönderir.
     */
    private function whatsappUrl(Order $order): string
    {
        $lines = [
            config('kosar.site.organization_name').' sipariş özeti',
            'Sipariş no: '.$order->number,
            '',
        ];

        foreach ($order->items as $item) {
            $lines[] = "{$item->quantity} x {$item->name}: ".number_format((float) $item->total, 2, ',', '.').' TL';
        }

        $lines[] = '';
        $lines[] = 'Toplam: '.number_format((float) $order->grand_total, 2, ',', '.').' TL (KDV dahil)';

        $digits = preg_replace('/\D/', '', (string) ($order->customer?->phone ?? ''));
        $local = preg_match('/(5\d{9})$/', (string) $digits, $m) === 1 ? '90'.$m[1] : '';

        return 'https://wa.me/'.$local.'?text='.rawurlencode(implode("\n", $lines));
    }
}
