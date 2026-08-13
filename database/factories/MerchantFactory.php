<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Merchant>
 */
class MerchantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone_prefix' => '+964',
            'phone' => fake()->numerify('##########'),
            'is_active' => true,
            'is_blocked' => false,
        ];
    }

    /**
     * Indicate that the merchant is blocked.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_blocked' => true,
            'blocked_at' => now(),
            'blocked_reason' => 'OTP limit exceeded',
        ]);
    }
}
