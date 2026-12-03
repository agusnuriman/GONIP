<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WalletEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletEntry>
 */
class WalletEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => fake()->randomElement([25000, 50000, 100000]),
            'type' => 'topup',
            'reference' => null,
            'created_at' => now(),
        ];
    }

    public function debit(): static
    {
        return $this->state(fn (array $attributes) => [
            'amount' => -abs($attributes['amount']),
            'type' => 'purchase',
        ]);
    }
}
