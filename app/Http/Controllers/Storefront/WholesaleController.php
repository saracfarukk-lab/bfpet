<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Customers\CreditAccount;
use App\Services\Pricing\DealerPricing;
use App\Services\Seo\SeoRenderer;
use App\Support\Dealer\DealerAccess;
use App\Support\Storefront\ProductQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Toptan alım (B2B) sayfası. Ziyaretçi ve onaysız hesap ürün listesini
 * fiyatsız görür; onaylı bayi bayi fiyatlarıyla tablo halinde toplu sipariş verir.
 */
class WholesaleController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly DealerPricing $pricing,
        private readonly CreditAccount $credit,
    ) {}

    public function __invoke(Request $request): View
    {
        $customer = DealerAccess::current();
        $canSeePrices = DealerAccess::canSeePrices($customer);
        $search = trim((string) $request->query('q', ''));

        $products = ProductQuery::visible()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('sku', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        $rows = [];

        foreach ($products as $product) {
            /** @var Product $product */
            $variations = $product->variations->where('is_active', true);

            if ($variations->isEmpty()) {
                $rows[] = $this->row($product, null, $canSeePrices);

                continue;
            }

            foreach ($variations as $variation) {
                $rows[] = $this->row($product, $variation, $canSeePrices);
            }
        }

        return view('site.wholesale.index', [
            'customer' => $customer,
            'canSeePrices' => $canSeePrices,
            'products' => $products,
            'rows' => $rows,
            'search' => $search,
            'credit' => $canSeePrices && $customer !== null && $this->credit->hasAccount($customer)
                ? $this->credit->summary($customer)
                : null,
            'seo' => $this->seo->utility('Toptan Alım', '/toptan/'),
        ]);
    }

    /**
     * @return array{product: Product, code: ?string, name: string, in_stock: bool, price: ?float}
     */
    private function row(Product $product, mixed $variation, bool $canSeePrices): array
    {
        $name = $product->name;

        if ($variation !== null && method_exists($variation, 'label') && $variation->label()) {
            $name .= ' — '.$variation->label();
        }

        $status = $variation?->stock_status ?? $product->stock_status;
        $statusValue = is_object($status) && property_exists($status, 'value') ? $status->value : (string) $status;

        return [
            'product' => $product,
            'code' => $variation?->sku ?: $product->sku,
            'name' => $name,
            'in_stock' => $statusValue !== 'outofstock',
            'price' => $canSeePrices ? $this->pricing->unitPrice($product, $variation) : null,
        ];
    }
}
