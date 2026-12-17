<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'phone' => '05'.$this->faker->numerify('#########'),
            'is_active' => true,
            'accepts_marketing' => false,
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * WordPress'ten tasinmis, henuz bcrypt'e yukseltilmemis musteri.
     */
    public function legacyPassword(string $phpassHash = '$P$Bxxxxxxxxxxxxxxxxxxxxxxxxxxxxx.'): static
    {
        return $this->state([
            'password' => null,
            'legacy_password_hash' => $phpassHash,
            'password_needs_rehash' => true,
        ]);
    }

    public function pendingDealer(): static
    {
        return $this->state([
            'company_name' => 'Örnek Pet Ltd. Şti.',
            'tax_office' => 'Kadıköy',
            'tax_number' => '1234567890',
            'approval_status' => Customer::APPROVAL_PENDING,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
