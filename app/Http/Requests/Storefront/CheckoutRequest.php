<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use App\Enums\PaymentMethod;
use App\Support\Geography\TurkishCities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $cities = TurkishCities::names();

        $address = [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:190'],
            'address_line_1' => ['required', 'string', 'max:500'],
            'address_line_2' => ['nullable', 'string', 'max:500'],
            'district' => ['nullable', 'string', 'max:120'],
            'city' => ['required', 'string', Rule::in($cities)],
            'postcode' => ['nullable', 'string', 'max:20'],
            'country' => ['required', 'in:TR'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:190'],
        ];

        $rules = [];

        foreach ($address as $field => $rule) {
            $rules['billing.'.$field] = $rule;
        }

        $rules['ship_to_different'] = ['sometimes', 'boolean'];
        $rules['customer_note'] = ['nullable', 'string', 'max:2000'];
        $rules['is_corporate'] = ['sometimes', 'boolean'];
        $rules['company_title'] = ['required_if:is_corporate,1', 'nullable', 'string', 'max:190'];
        $rules['tax_office'] = ['required_if:is_corporate,1', 'nullable', 'string', 'max:190'];
        $rules['tax_number'] = ['required_if:is_corporate,1', 'nullable', 'string', 'max:40'];
        $rules['invoice_address'] = ['required_if:is_corporate,1', 'nullable', 'string', 'max:1000'];
        $rules['payment_method'] = ['required', Rule::in(PaymentMethod::availableValuesFor($this->user('customer')))];
        $rules['accept_terms'] = ['accepted'];

        if ($this->boolean('ship_to_different')) {
            foreach ($address as $field => $rule) {
                if ($field === 'email') {
                    $rules['shipping.'.$field] = ['nullable', 'email', 'max:190'];
                    continue;
                }

                $rules['shipping.'.$field] = $rule;
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'billing.first_name.required' => 'Fatura için ad gerekli.',
            'billing.last_name.required' => 'Fatura için soyad gerekli.',
            'billing.address_line_1.required' => 'Fatura adresi gerekli.',
            'billing.city.required' => 'İl seçin.',
            'billing.phone.required' => 'Telefon gerekli.',
            'billing.email.required' => 'E-posta gerekli.',
            'accept_terms.accepted' => 'Satış sözleşmesini kabul etmelisiniz.',
            'company_title.required_if' => 'Kurumsal faturada unvan gerekli.',
            'tax_office.required_if' => 'Vergi dairesi gerekli.',
            'tax_number.required_if' => 'Vergi numarası gerekli.',
            'invoice_address.required_if' => 'Fatura adresi gerekli.',
            'payment_method.required' => 'Ödeme yöntemi seçin.',
            'payment_method.in' => 'Geçerli bir ödeme yöntemi seçin.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = $this->validated();
        $data['ship_to_billing'] = ! $this->boolean('ship_to_different');
        $data['is_corporate'] = $this->boolean('is_corporate');
        $data['billing']['country'] = 'TR';

        if ($data['ship_to_billing']) {
            $data['shipping'] = $data['billing'];
        } else {
            $data['shipping']['country'] = 'TR';

            if (! filled($data['shipping']['email'] ?? null)) {
                $data['shipping']['email'] = $data['billing']['email'];
            }
        }

        return $data;
    }
}
