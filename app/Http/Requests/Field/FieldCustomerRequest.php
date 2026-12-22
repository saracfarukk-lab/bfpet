<?php

declare(strict_types=1);

namespace App\Http\Requests\Field;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FieldCustomerRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $customer = $this->route('customer');
        $customerId = $customer instanceof Customer ? $customer->id : null;

        $taxNumber = ['nullable', 'string', 'regex:/^(\d{10}|\d{11})$/'];

        if ($customerId !== null) {
            $taxNumber[] = Rule::unique('customers', 'tax_number')->ignore($customerId);
        }

        return [
            'company_name' => ['required', 'string', 'max:190'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[\d\s()+-]{10,}$/'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('customers', 'email')->ignore($customerId)],
            'tax_office' => ['nullable', 'required_with:tax_number', 'string', 'max:120'],
            'tax_number' => $taxNumber,
            'city' => ['required', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'address_line_1' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_name.required' => 'Firma / mağaza adını yazın.',
            'first_name.required' => 'Yetkilinin adını yazın.',
            'phone.required' => 'Telefon numarasını yazın.',
            'phone.regex' => 'Telefon numarası en az 10 haneli olmalı.',
            'email.email' => 'Geçerli bir e-posta yazın.',
            'email.unique' => 'Bu e-posta başka bir caride kayıtlı.',
            'tax_office.required_with' => 'Vergi numarası girildiğinde vergi dairesi de gerekir.',
            'tax_number.regex' => 'Vergi numarası 10, TC kimlik numarası 11 haneli olmalı.',
            'tax_number.unique' => 'Bu vergi numarası başka bir caride kayıtlı.',
            'city.required' => 'İl yazın.',
            'district.required' => 'İlçe yazın.',
            'address_line_1.required' => 'Teslimat adresini yazın.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => filled($this->input('email')) ? mb_strtolower(trim((string) $this->input('email'))) : null,
            'tax_number' => filled($this->input('tax_number'))
                ? preg_replace('/\s+/', '', (string) $this->input('tax_number'))
                : null,
        ]);
    }
}
