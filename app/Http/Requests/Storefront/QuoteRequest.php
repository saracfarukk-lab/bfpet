<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) config('kosar.bulk_quote.enabled');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $min = (int) config('kosar.bulk_quote.min_quantity');

        return [
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'quantity' => ['required', 'integer', 'min:'.$min, 'max:100000'],
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:160'],
            'city' => ['nullable', 'string', 'max:80'],
            'sector' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:4000'],
            'kvkk_accepted' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $min = (int) config('kosar.bulk_quote.min_quantity');

        return [
            'quantity.required' => 'Adet girin.',
            'quantity.min' => "Toplu teklif için en az {$min} adet gerekir.",
            'name.required' => 'Adınızı yazın.',
            'phone.required' => 'Telefon numaranızı yazın.',
            'email.required' => 'E-posta adresinizi yazın.',
            'email.email' => 'Geçerli bir e-posta yazın.',
            'kvkk_accepted.accepted' => 'Devam etmek için KVKK metnini onaylayın.',
        ];
    }
}
