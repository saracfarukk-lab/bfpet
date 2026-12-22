<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\NkolayClient;
use App\Services\Payments\PaymentCallbackProcessor;
use App\Services\Payments\PaymentCredentials;
use App\Services\Payments\PaymentStarter;
use App\Services\Payments\PaytrClient;
use App\Services\Payments\PaytrHasher;
use App\Services\Seo\SeoRenderer;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly PaymentStarter $starter,
        private readonly PaymentCallbackProcessor $processor,
        private readonly PaytrClient $paytr,
        private readonly NkolayClient $nkolay,
        private readonly PaymentCredentials $credentials,
        private readonly LiveWriteGuard $guard,
    ) {}

    public function pay(Request $request, Order $order): View|RedirectResponse
    {
        $this->authorizeCheckoutOrder($request, $order);

        if ($order->isPaid() || PaymentMethod::tryFrom((string) $order->payment_method)?->isOffline()) {
            $request->session()->put('checkout.order_id', $order->id);

            return redirect()->route('checkout.thanks');
        }

        try {
            $session = $this->starter->start($order, (string) $request->ip());
        } catch (PaymentException $exception) {
            return view('site.checkout-pay', [
                'order' => $order,
                'session' => null,
                'error' => $exception->getMessage(),
                'canSimulate' => ! $this->guard->allows(LiveWriteGuard::CHANNEL_PAYMENT),
                'seo' => $this->seo->utility('Ödeme', '/odeme/pay/'.$order->number.'/'),
            ]);
        }

        return view('site.checkout-pay', [
            'order' => $order,
            'session' => $session,
            'error' => $request->boolean('failed') || $request->query('failed')
                ? 'Ödeme tamamlanamadı. Tekrar deneyebilirsiniz.'
                : null,
            'canSimulate' => $session->wasDryRun && ! $this->guard->allows(LiveWriteGuard::CHANNEL_PAYMENT),
            'seo' => $this->seo->utility('Ödeme', '/odeme/pay/'.$order->number.'/'),
        ]);
    }

    public function simulate(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeCheckoutOrder($request, $order);

        if ($this->guard->allows(LiveWriteGuard::CHANNEL_PAYMENT)) {
            abort(403, 'Canlı ödeme açıkken simülasyon kullanılamaz.');
        }

        $data = $request->validate([
            'result' => ['required', 'in:success,failed'],
        ]);

        $session = $this->starter->start($order, (string) $request->ip());
        $status = $data['result'] === 'success' ? 'success' : 'failed';
        $amount = $this->paytr->amountInKurus($order);

        if ($session->gateway === 'nkolay') {
            $hash = $this->nkolay->sign($session->merchantOid, $status, $amount);
            $this->processor->process(
                'nkolay',
                $session->merchantOid,
                $status,
                $amount,
                $hash,
                $this->nkolay->signatureIsValid($session->merchantOid, $status, $amount, $hash),
                ['source' => 'dry-run', 'installment_count' => $order->installment_count],
                (string) $request->ip(),
                (int) $amount,
            );
        } else {
            $hash = PaytrHasher::callback(
                $session->merchantOid,
                $this->credentials->paytrMerchantSalt(),
                $status,
                $amount,
                $this->credentials->paytrMerchantKey(),
            );

            $this->processor->process(
                'paytr',
                $session->merchantOid,
                $status,
                $amount,
                $hash,
                PaytrHasher::callbackIsValid(
                    $session->merchantOid,
                    $this->credentials->paytrMerchantSalt(),
                    $status,
                    $amount,
                    $this->credentials->paytrMerchantKey(),
                    $hash,
                ),
                [
                    'merchant_oid' => $session->merchantOid,
                    'status' => $status,
                    'total_amount' => $amount,
                    'hash' => $hash,
                    'source' => 'dry-run',
                    'installment_count' => $order->installment_count,
                ],
                (string) $request->ip(),
                (int) $amount,
            );
        }

        $order->refresh();

        if ($order->isPaid() || $order->payments()->where('status', PaymentStatus::Paid)->exists()) {
            $request->session()->put('checkout.order_id', $order->id);

            return redirect()->route('checkout.thanks');
        }

        return redirect()
            ->route('checkout.pay', $order)
            ->withErrors(['payment' => 'Ödeme başarısız olarak işaretlendi.']);
    }

    public function paytrCallback(Request $request): Response
    {
        $oid = (string) $request->input('merchant_oid', '');
        $status = (string) $request->input('status', '');
        $total = (string) $request->input('total_amount', '');
        $hash = (string) $request->input('hash', '');

        $valid = $oid !== '' && PaytrHasher::callbackIsValid(
            $oid,
            $this->credentials->paytrMerchantSalt(),
            $status,
            $total,
            $this->credentials->paytrMerchantKey(),
            $hash,
        );

        $result = $this->processor->process(
            'paytr',
            $oid,
            $status,
            $total,
            $hash,
            $valid,
            $request->all(),
            (string) $request->ip(),
            $this->expectedKurusFromOid($oid),
        );

        return response($result, str_starts_with($result, 'OK') ? 200 : 400)
            ->header('Content-Type', 'text/plain');
    }

    public function nkolayFail(Request $request, Order $order): RedirectResponse
    {
        // N Kolay fail dönüşünde oturum çerezi gelmeyebilir; checkout oturumunu yenile.
        $request->session()->put('checkout.order_id', $order->id);

        return redirect()->to(url('/odeme/pay/'.$order->number.'/').'?failed=1');
    }

    public function nkolayCallback(Request $request): RedirectResponse|Response
    {
        $payload = $request->all();
        $parsed = $this->nkolay->parseCallback($payload);
        $reference = $parsed['reference'];
        $status = $parsed['success'] ? 'success' : 'failed';
        $total = $parsed['amount_kurus'];
        $hash = $parsed['hash'];
        $valid = $parsed['valid'];

        $orderId = $reference !== '' ? $this->nkolay->parseOrderId($reference) : null;
        $order = $orderId !== null ? Order::query()->find($orderId) : null;

        if ($order === null && $reference !== '') {
            $payment = Payment::query()
                ->with('order')
                ->where('gateway', 'nkolay')
                ->where('provider_reference', $reference)
                ->latest('id')
                ->first();
            $order = $payment?->order;
        }

        $expected = $order ? (int) $this->paytr->amountInKurus($order) : null;

        $this->processor->process(
            'nkolay',
            $reference !== '' ? $reference : 'missing',
            $status,
            $total !== '' ? $total : '0',
            $hash !== '' ? $hash : 'missing',
            $valid && $reference !== '',
            array_merge($payload, ['source' => 'nkolay.vpos']),
            (string) $request->ip(),
            $expected,
        );

        if ($order !== null && $parsed['success'] && $valid) {
            $request->session()->put('checkout.order_id', $order->id);

            return redirect()->route('checkout.thanks');
        }

        if ($order !== null) {
            return redirect()->route('checkout.pay', $order).'?failed=1';
        }

        return redirect()->route('checkout.show');
    }

    private function authorizeCheckoutOrder(Request $request, Order $order): void
    {
        $sessionId = (int) $request->session()->get('checkout.order_id');
        $customerId = $request->user('customer')?->id;

        if ($sessionId === (int) $order->id) {
            return;
        }

        if ($customerId !== null && $customerId === $order->customer_id) {
            return;
        }

        abort(403, 'Bu ödemeye erişemezsiniz.');
    }

    private function expectedKurusFromOid(string $oid): ?int
    {
        $orderId = $this->paytr->parseOrderId($oid);

        if ($orderId === null) {
            return null;
        }

        $order = Order::query()->find($orderId);

        return $order ? (int) $this->paytr->amountInKurus($order) : null;
    }
}
