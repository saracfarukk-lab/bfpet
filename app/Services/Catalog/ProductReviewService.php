<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductReview;

class ProductReviewService
{
    public function syncProductRating(?Product $product): void
    {
        if ($product === null) {
            return;
        }

        $stats = ProductReview::query()
            ->where('product_id', $product->id)
            ->where('approved', true)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as average')
            ->first();

        $product->forceFill([
            'review_count' => (int) ($stats->total ?? 0),
            'average_rating' => round((float) ($stats->average ?? 0), 2),
        ])->save();
    }
}
