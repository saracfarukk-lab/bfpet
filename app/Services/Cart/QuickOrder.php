<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Exceptions\CartException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;

/**
 * Bayi hizli siparisi: urun kodu (SKU) + adet ile toplu sepete ekleme
 * ve gecmis bir siparisi ayni urunlerle tekrar sepete koyma.
 */
class QuickOrder
{
    public function __construct(private readonly CartManager $carts) {}

    /**
     * "KOD ADET" satirlarini cozer. Ayirac bosluk, sekme, ; veya , olabilir
     * (Excel'den yapistirilan iki sutun da sekmeyle gelir). Adet yazilmazsa 1 sayilir.
     *
     * @return list<array{code: string, quantity: int, line: int}>
     */
    public function parse(string $text): array
    {
        $rows = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $index => $raw) {
            $line = trim($raw);

            if ($line === '') {
                continue;
            }

            $parts = preg_split('/[\s;,]+/', $line) ?: [];
            $code = trim((string) ($parts[0] ?? ''));
            $qtyRaw = trim((string) ($parts[1] ?? '1'));

            if ($code === '') {
                continue;
            }

            $rows[] = [
                'code' => $code,
                'quantity' => ctype_digit($qtyRaw) ? (int) $qtyRaw : 0,
                'line' => $index + 1,
            ];
        }

        return $rows;
    }

    /**
     * Ayni kod birden fazla yazildiysa adetler toplanir.
     *
     * @param  list<array{code: string, quantity: int}>  $rows
     * @return array{added: list<array{code: string, name: string, quantity: int}>, errors: list<array{code: string, message: string}>}
     */
    public function addRows(array $rows): array
    {
        $merged = [];
        $errors = [];

        foreach ($rows as $row) {
            $key = mb_strtoupper(trim($row['code']));

            if ($key === '') {
                continue;
            }

            if ($row['quantity'] < 1) {
                $errors[] = ['code' => $row['code'], 'message' => 'Adet geçersiz.'];

                continue;
            }

            $merged[$key] = [
                'code' => $merged[$key]['code'] ?? trim($row['code']),
                'quantity' => ($merged[$key]['quantity'] ?? 0) + $row['quantity'],
            ];
        }

        $added = [];

        foreach ($merged as $row) {
            $target = $this->resolve($row['code']);

            if ($target === null) {
                $errors[] = ['code' => $row['code'], 'message' => 'Bu kodla ürün bulunamadı.'];

                continue;
            }

            [$product, $variation] = $target;

            try {
                $this->carts->add($product->id, $row['quantity'], $variation?->id);
                $added[] = [
                    'code' => $row['code'],
                    'name' => $variation ? $product->name.' · '.$variation->label() : $product->name,
                    'quantity' => $row['quantity'],
                ];
            } catch (CartException $exception) {
                $errors[] = ['code' => $row['code'], 'message' => $exception->getMessage()];
            }
        }

        return ['added' => $added, 'errors' => $errors];
    }

    /**
     * Gecmis siparisin kalemlerini guncel fiyatla sepete ekler.
     *
     * @return array{added: list<array{code: string, name: string, quantity: int}>, errors: list<array{code: string, message: string}>}
     */
    public function reorder(Order $order): array
    {
        $order->loadMissing('items');
        $added = [];
        $errors = [];

        foreach ($order->items as $item) {
            $label = (string) ($item->sku ?: $item->name);

            if ($item->product_id === null) {
                $errors[] = ['code' => $label, 'message' => $item->name.' artık satılmıyor.'];

                continue;
            }

            try {
                $this->carts->add((int) $item->product_id, (int) $item->quantity, $item->product_variation_id);
                $added[] = ['code' => $label, 'name' => (string) $item->name, 'quantity' => (int) $item->quantity];
            } catch (CartException $exception) {
                $errors[] = ['code' => $label, 'message' => $item->name.': '.$exception->getMessage()];
            }
        }

        return ['added' => $added, 'errors' => $errors];
    }

    /**
     * Once varyasyon kodu, sonra urun kodu aranir. Buyuk/kucuk harf duyarsizdir.
     *
     * @return array{0: Product, 1: ProductVariation|null}|null
     */
    private function resolve(string $code): ?array
    {
        $upper = mb_strtoupper($code);

        $variation = ProductVariation::query()
            ->whereRaw('UPPER(sku) = ?', [$upper])
            ->where('is_active', true)
            ->with('product')
            ->first();

        if ($variation !== null && $variation->product !== null) {
            return [$variation->product, $variation];
        }

        $product = Product::query()
            ->published()
            ->whereRaw('UPPER(sku) = ?', [$upper])
            ->first();

        if ($product === null) {
            return null;
        }

        return [$product, null];
    }
}
