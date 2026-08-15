<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Order;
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

        if ($order->isPaid()) {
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
            'error' => $request->query('failed') ? 'Ödeme tamamlanamadı. Tekrar deneyebilirsiniz.' : null,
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

    public function nkolayCallback(Request $request): Response
    {
        $reference = (string) $request->input('merchant_oid', $request->input('reference', ''));
        $status = (string) $request->input('status', '');
        $total = (string) $request->input('total_amount', '');
        $hash = (string) $request->input('hash', '');

        $valid = $reference !== '' && $this->nkolay->signatureIsValid($reference, $status, $total, $hash);

        $orderId = $this->nkolay->parseOrderId($reference);
        $expected = null;

        if ($orderId !== null) {
            $nkolayOrder = Order::query()->find($orderId);
            $expected = $nkolayOrder ? (int) $this->paytr->amountInKurus($nkolayOrder) : null;
        }

        $result = $this->processor->process(
            'nkolay',
            $reference,
            $status,
            $total,
            $hash,
            $valid,
            $request->all(),
            (string) $request->ip(),
            $expected,
        );

        return response($result, str_starts_with($result, 'OK') ? 200 : 400)
            ->header('Content-Type', 'text/plain');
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
