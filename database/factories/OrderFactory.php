<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = $this->faker->numberBetween(500, 30_000);

        return [
            'number' => 'KG'.$this->faker->unique()->numberBetween(100_000, 999_999),
            'customer_id' => Customer::factory(),
            'status' => OrderStatus::Pending,
            'currency' => 'TRY',
            'items_subtotal' => $subtotal,
            'discount_total' => 0,
            'shipping_total' => 0,
            'tax_total' => round($subtotal * 0.2, 2),
            'grand_total' => $subtotal,
            'payment_method' => 'paytr',
            'payment_method_title' => 'Kredi Kartı',
            'shipping_method' => 'free_shipping',
            'shipping_method_title' => 'Ücretsiz Kargo',
            'is_free_shipping' => true,
            'billing_address' => $this->address(),
            'shipping_address' => $this->address(),
            'created_via' => 'checkout',
            'placed_at' => now(),
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status' => OrderStatus::Processing,
            'paid_at' => now(),
        ]);
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function guest(): static
    {
        return $this->state(['customer_id' => null]);
    }

    public function corporate(): static
    {
        return $this->state([
            'is_corporate' => true,
            'company_title' => $this->faker->company().' A.Ş.',
            'tax_office' => $this->faker->city().' Vergi Dairesi',
            'tax_number' => $this->faker->numerify('##########'),
            'invoice_address' => $this->faker->address(),
        ]);
    }

    public function fromMarketplace(string $channel): static
    {
        return $this->state([
            'created_via' => $channel,
            'customer_id' => null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function address(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'address_line_1' => $this->faker->streetAddress(),
            'district' => $this->faker->citySuffix(),
            'city' => $this->faker->city(),
            'postcode' => $this->faker->numerify('34###'),
            'country' => 'TR',
            'phone' => '05'.$this->faker->numerify('#########'),
            'email' => $this->faker->safeEmail(),
        ];
    }
}
