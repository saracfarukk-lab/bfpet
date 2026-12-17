<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Cart\QuickOrder;
use App\Services\Seo\SeoRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuickOrderController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly QuickOrder $quickOrder,
    ) {}

    public function show(): View
    {
        return view('site.account.quick-order', [
            'seo' => $this->seo->utility('Hızlı sipariş', '/hesabim/hizli-siparis/'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lines' => ['nullable', 'string', 'max:20000'],
            'rows' => ['nullable', 'array', 'max:200'],
            'rows.*.code' => ['nullable', 'string', 'max:100'],
            'rows.*.quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $rows = [];

        foreach ($data['rows'] ?? [] as $row) {
            $code = trim((string) ($row['code'] ?? ''));

            // Toptan liste tablosu her satırı gönderir; adet girilmeyenler atlanır.
            if ($request->boolean('skip_empty') && (int) ($row['quantity'] ?? 0) < 1) {
                continue;
            }

            if ($code !== '') {
                $rows[] = ['code' => $code, 'quantity' => (int) ($row['quantity'] ?? 1)];
            }
        }

        foreach ($this->quickOrder->parse((string) ($data['lines'] ?? '')) as $row) {
            $rows[] = ['code' => $row['code'], 'quantity' => $row['quantity']];
        }

        if ($rows === []) {
            return back()->withInput()->withErrors(['lines' => 'En az bir ürün kodu girin.']);
        }

        $result = $this->quickOrder->addRows($rows);

        return $this->respond($result, back()->withInput());
    }

    public function reorder(string $number): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $order = $customer->orders()->with('items')->where('number', $number)->firstOrFail();

        $result = $this->quickOrder->reorder($order);

        return $this->respond($result, back());
    }

    /**
     * @param  array{added: list<array<string, mixed>>, errors: list<array{code: string, message: string}>}  $result
     */
    private function respond(array $result, RedirectResponse $fallback): RedirectResponse
    {
        $count = count($result['added']);

        if ($count === 0) {
            return $fallback->with('quick_order_errors', $result['errors'])
                ->withErrors(['lines' => 'Hiçbir ürün sepete eklenemedi.']);
        }

        return redirect('/sepet/')
            ->with('status', "{$count} ürün sepete eklendi.")
            ->with('quick_order_errors', $result['errors']);
    }
}
