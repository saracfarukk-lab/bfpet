<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    protected $model = CustomerAddress::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'type' => 'shipping',
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'address_line_1' => $this->faker->streetAddress(),
            'district' => $this->faker->citySuffix(),
            'city' => $this->faker->city(),
            'postcode' => $this->faker->numerify('34###'),
            'country' => 'TR',
            'phone' => '05'.$this->faker->numerify('#########'),
            'is_default' => true,
        ];
    }

    public function billing(): static
    {
        return $this->state(['type' => 'billing']);
    }
}
