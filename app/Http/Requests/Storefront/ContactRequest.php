<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) config('kosar.contact.enabled');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:160'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:4000'],
            'kvkk_accepted' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Adınızı yazın.',
            'phone.required' => 'Telefon numaranızı yazın.',
            'email.required' => 'E-posta adresinizi yazın.',
            'email.email' => 'Geçerli bir e-posta yazın.',
            'subject.required' => 'Konu yazın.',
            'message.required' => 'Mesajınızı yazın.',
            'kvkk_accepted.accepted' => 'Devam etmek için KVKK metnini onaylayın.',
        ];
    }
}
