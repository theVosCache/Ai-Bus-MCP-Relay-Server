<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Bus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bus>
 */
class BusFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->regexify('[a-z]{4,10}')];
    }

    /**
     * Open to everyone with an account.
     */
    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }
}
