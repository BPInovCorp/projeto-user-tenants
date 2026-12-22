<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word()).' Plan';

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'description' => fake()->sentence(),
            'price_cents' => fake()->randomElement([0, 1900, 2900, 4900, 7900]),
            'currency' => 'EUR',
            'billing_period' => 'monthly',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
            'max_users' => fake()->randomElement([3, 5, 10, 25, null]),
            'max_storage_mb' => 2048,
            'trial_days' => 14,
            'features' => [],
        ];
    }

    public function inactive(): static
    {
        return $this->state(static fn (): array => [
            'is_active' => false,
        ]);
    }

    public function unlimitedUsers(): static
    {
        return $this->state(static fn (): array => [
            'max_users' => null,
        ]);
    }

    /**
     * @param  list<string>  $features
     */
    public function withFeatures(array $features): static
    {
        return $this->state(static fn (): array => [
            'features' => $features,
        ]);
    }
}
