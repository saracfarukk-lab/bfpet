<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\QuoteRequest;
use App\Models\BulkQuote;
use App\Models\Product;
use App\Services\Seo\SeoRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function create(Request $request): View
    {
        $product = null;
        $productId = $request->integer('product');

        if ($productId > 0) {
            $product = Product::query()->published()->find($productId);
        }

        return view('site.quote', [
            'product' => $product,
            'minQuantity' => (int) config('kosar.bulk_quote.min_quantity'),
            'seo' => $this->seo->utility('Toplu teklif', '/teklif/', 'noindex, follow'),
        ]);
    }

    public function store(QuoteRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $quote = BulkQuote::query()->create([
            'reference' => BulkQuote::nextReference(),
            'product_id' => $data['product_id'] ?? null,
            'quantity' => $data['quantity'],
            'name' => $data['name'],
            'company' => $data['company'] ?? null,
            'phone' => $data['phone'],
            'email' => $data['email'],
            'city' => $data['city'] ?? null,
            'sector' => $data['sector'] ?? null,
            'note' => $data['note'] ?? null,
            'kvkk_accepted' => true,
            'status' => QuoteStatus::New,
            'ip_address' => $request->ip(),
        ]);

        return redirect('/teklif/')
            ->with('status', 'Teklif talebiniz alındı. Referans numaranız: '.$quote->reference);
    }
}
