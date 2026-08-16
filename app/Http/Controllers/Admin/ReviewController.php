<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\Catalog\ProductReviewService;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ProductReviewService $reviews,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $reviews = ProductReview::query()
            ->with('product')
            ->when($request->filled('approved'), fn ($q) => $q->where('approved', $request->boolean('approved')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
        ]);
    }

    public function approve(ProductReview $review): RedirectResponse
    {
        $review->update(['approved' => true]);
        $this->reviews->syncProductRating($review->product);
        $this->logger->log('review.approved', "Yorum onaylandı #{$review->id}", $review);

        return back()->with('status', 'Yorum onaylandı.');
    }

    public function destroy(ProductReview $review): RedirectResponse
    {
        $product = $review->product;
        $review->delete();
        $this->reviews->syncProductRating($product);
        $this->logger->log('review.deleted', "Yorum silindi #{$review->id}");

        return back()->with('status', 'Yorum silindi.');
    }
}
