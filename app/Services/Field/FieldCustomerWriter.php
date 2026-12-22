<?php

declare(strict_types=1);

namespace App\Services\Field;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Support\Dealer\DealerAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sahada cari kartı açma ve güncelleme.
 */
class FieldCustomerWriter
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $user): Customer
    {
        return DB::transaction(function () use ($data, $user): Customer {
            $customer = Customer::query()->create([
                ...$this->attributes($data),
                'email' => $data['email'] ?? Customer::placeholderEmail(),
                // Bayi web sitesine girmek isterse "Şifremi unuttum" ile belirler.
                'password' => Str::password(32),
                'is_active' => true,
                'created_by_user_id' => $user->id,
            ]);

            $approved = (bool) config('kosar.field.auto_approve', true);

            $customer->forceFill([
                'approval_status' => $approved ? Customer::APPROVAL_APPROVED : Customer::APPROVAL_PENDING,
                'approved_at' => $approved ? now() : null,
                'approved_by' => $approved ? $user->id : null,
            ])->save();

            if ($approved) {
                $customer->groups()->syncWithoutDetaching([DealerAccess::dealerGroup()->getKey()]);
            }

            $this->saveAddresses($customer, $data);

            return $customer;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data): Customer {
            $customer->fill($this->attributes($data));

            if (filled($data['email'] ?? null)) {
                $customer->email = $data['email'];
            }

            $customer->save();
            $this->saveAddresses($customer, $data);

            return $customer;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'company_name' => $data['company_name'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'phone' => $data['phone'],
            'tax_office' => $data['tax_office'] ?? null,
            'tax_number' => $data['tax_number'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveAddresses(Customer $customer, array $data): void
    {
        foreach ([CustomerAddress::TYPE_BILLING, CustomerAddress::TYPE_SHIPPING] as $type) {
            $address = $customer->defaultAddress($type) ?? $customer->addresses()->make(['type' => $type]);

            $address->fill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'] ?? null,
                'company' => $data['company_name'],
                'address_line_1' => $data['address_line_1'],
                'district' => $data['district'],
                'city' => $data['city'],
                'country' => 'TR',
                'phone' => $data['phone'],
                'email' => $customer->contactEmail(),
                'is_default' => true,
            ])->save();
        }
    }
}
