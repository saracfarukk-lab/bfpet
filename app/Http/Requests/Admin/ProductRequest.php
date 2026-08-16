<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Product;
use App\Services\Seo\SeoMetaWriter;
use App\Support\Auth\PricingAuthority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $emptyToNull = [
            'slug', 'sku', 'barcode', 'brand_id', 'published_at',
            'regular_price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'cost_price',
            'stock_quantity', 'low_stock_threshold', 'weight', 'length', 'width', 'height',
            'featured_media_id',
        ];

        $merge = [];

        foreach ($emptyToNull as $key) {
            if ($this->input($key) === '') {
                $merge[$key] = null;
            }
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'type' => ['required', Rule::enum(ProductType::class)],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'sku' => ['nullable', 'string', 'max:120', Rule::unique('products', 'sku')->ignore($product?->id)],
            'barcode' => ['nullable', 'string', 'max:60'],
            'short_description' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:200000'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'published_at' => ['nullable', 'date'],

            'regular_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'lt:regular_price'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after:sale_starts_at'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'tax_rate' => ['required', 'integer', 'min:0', 'max:100'],

            'manage_stock' => ['boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:-99999', 'max:999999'],
            'stock_status' => ['required', Rule::enum(StockStatus::class)],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'allow_backorders' => ['boolean'],
            'stock_note' => ['nullable', 'string', 'max:255'],

            'weight' => ['nullable', 'numeric', 'min:0', 'max:9999.999'],
            'length' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'width' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],

            'is_featured' => ['boolean'],
            'catalog_visibility' => ['required', Rule::in(['visible', 'catalog', 'search', 'hidden'])],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'free_shipping' => ['boolean'],
            'show_installments' => ['boolean'],
            'bulk_quote_enabled' => ['boolean'],

            'categories' => ['array'],
            'categories.*' => ['integer', 'exists:product_categories,id'],
            'tags' => ['array'],
            'tags.*' => ['integer', 'exists:product_tags,id'],

            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'gallery' => ['array', 'max:24'],
            'gallery.*' => ['integer', 'exists:media,id'],

            'attributes' => ['array', 'max:30'],
            'attributes.*.attribute_id' => ['nullable', 'integer', 'exists:attributes,id'],
            'attributes.*.custom_name' => ['nullable', 'string', 'max:255'],
            'attributes.*.custom_values' => ['nullable', 'string', 'max:2000'],
            'attributes.*.values' => ['array'],
            'attributes.*.values.*' => ['integer', 'exists:attribute_values,id'],
            'attributes.*.is_visible' => ['boolean'],
            'attributes.*.is_variation' => ['boolean'],

            'faq' => ['array', 'max:20'],
            'faq.*.question' => ['nullable', 'string', 'max:500'],
            'faq.*.answer' => ['nullable', 'string', 'max:5000'],

            ...SeoMetaWriter::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.',
            'sale_price.lt' => 'İndirimli fiyat normal fiyattan düşük olmalı.',
            'sale_ends_at.after' => 'İndirim bitiş tarihi başlangıçtan sonra olmalı.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->requirePriceForPublishedSimpleProducts($validator);
                $this->requireNameForCustomAttributes($validator);
                $this->requireBothFaqFields($validator);
            },
        ];
    }

    /**
     * Fiyatsiz basit urun magazada satin alinamaz; taslak disinda engellenir.
     */
    private function requirePriceForPublishedSimpleProducts(Validator $validator): void
    {
        if (! PricingAuthority::allows($this->user())) {
            return;
        }

        $isPublishedSimple = $this->input('status') === ProductStatus::Published->value
            && $this->input('type') === ProductType::Simple->value;

        if ($isPublishedSimple && blank($this->input('regular_price'))) {
            $validator->errors()->add('regular_price', 'Yayındaki basit ürünlerde normal fiyat zorunludur.');
        }
    }

    private function requireNameForCustomAttributes(Validator $validator): void
    {
        foreach ((array) $this->input('attributes', []) as $index => $row) {
            $hasGlobal = filled($row['attribute_id'] ?? null);
            $hasCustom = filled($row['custom_name'] ?? null);

            if (! $hasGlobal && ! $hasCustom && filled($row['custom_values'] ?? null)) {
                $validator->errors()->add("attributes.{$index}.custom_name", 'Özellik adı girin veya listeden bir özellik seçin.');
            }
        }
    }

    private function requireBothFaqFields(Validator $validator): void
    {
        foreach ((array) $this->input('faq', []) as $index => $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));

            if ($question !== '' && $answer === '') {
                $validator->errors()->add("faq.{$index}.answer", 'Soruya karşılık bir cevap girin.');
            }

            if ($answer !== '' && $question === '') {
                $validator->errors()->add("faq.{$index}.question", 'Cevaba karşılık bir soru girin.');
            }
        }
    }
}
