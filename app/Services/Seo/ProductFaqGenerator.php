<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Product;

/**
 * Urun SSS'si yalnizca panelde girilen kayitlardan uretilir.
 *
 * @phpstan-type FaqItem array{question: string, answer: string}
 */
class ProductFaqGenerator
{
    /**
     * @return list<FaqItem>
     */
    public function items(Product $product): array
    {
        return $this->stored($product);
    }

    /**
     * @return list<FaqItem>
     */
    private function stored(Product $product): array
    {
        $items = [];

        foreach ($product->faq ?? [] as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));

            if ($question === '' || $answer === '') {
                continue;
            }

            $items[] = ['question' => $question, 'answer' => $answer];
        }

        return $items;
    }
}
