<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payer_name' => fake()->name(),
            'payer_document' => fake()->numerify('###########'),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'description' => fake()->sentence(4),
            'external_reference' => fake()->unique()->uuid(),
        ];
    }

    public function processing(): static
    {
        return $this->state(['status' => TransactionStatus::Processing]);
    }

    public function paid(): static
    {
        return $this->state([
            'status' => TransactionStatus::Paid,
            'processed_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'status' => TransactionStatus::Failed,
            'processed_at' => now(),
        ]);
    }
}
