<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EngagementController extends Controller
{
    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ], [
            'email.required' => 'E-posta adresinizi yazın.',
            'email.email' => 'Geçerli bir e-posta yazın.',
        ]);

        $subscriber = NewsletterSubscriber::query()->firstOrNew(['email' => strtolower($data['email'])]);
        $subscriber->active = true;
        $subscriber->subscribed_at ??= now();
        $subscriber->save();

        return back()->with('status', 'Bülten aboneliğiniz kaydedildi.');
    }

    public function storeReview(Request $request, string $slug): RedirectResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:4000'],
        ]);

        ProductReview::query()->create([
            ...$data,
            'product_id' => $product->id,
            'customer_id' => auth('customer')->id(),
            'approved' => false,
        ]);

        return back()->with('status', 'Yorumunuz alındı. Onay sonrası yayınlanır.');
    }
}
