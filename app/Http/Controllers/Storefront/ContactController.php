<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ContactRequest;
use App\Models\ContactInquiry;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function store(ContactRequest $request): RedirectResponse
    {
        $path = '/'.trim((string) config('kosar.contact.page_slug'), '/').'/';

        if (filled($request->input('website'))) {
            return redirect($this->returnPath($request, $path))->with('status', 'Mesajınız alındı. En kısa sürede dönüş yapacağız.');
        }

        $data = $request->safe()->except('website');

        ContactInquiry::query()->create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'product_id' => $data['product_id'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'kvkk_accepted' => true,
            'status' => InquiryStatus::New,
            'ip_address' => $request->ip(),
        ]);

        return redirect($this->returnPath($request, $path))->with('status', 'Mesajınız alındı. En kısa sürede dönüş yapacağız.');
    }

    private function returnPath(ContactRequest $request, string $fallback): string
    {
        $productId = $request->integer('product_id');

        if ($productId > 0) {
            $url = Product::query()->find($productId)?->url();

            if (filled($url)) {
                return $url;
            }
        }

        return $fallback;
    }
}
