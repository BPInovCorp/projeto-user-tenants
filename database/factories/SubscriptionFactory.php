<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'plan_id' => Plan::factory(),
            'status' => SubscriptionStatus::Trialing,
            'starts_at' => now(),
            'trial_ends_at' => now()->addDays(14),
            'trial_warning_sent_at' => null,
            'ends_at' => null,
            'canceled_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(static fn (): array => [
            'status' => SubscriptionStatus::Active,
            'trial_ends_at' => null,
            'ends_at' => now()->addMonth(),
        ]);
    }

    public function expiredTrial(): static
    {
        return $this->state(static fn (): array => [
            'status' => SubscriptionStatus::PastDue,
            'trial_ends_at' => now()->subDay(),
        ]);
    }

    public function warningSent(): static
    {
        return $this->state(static fn (): array => [
            'trial_warning_sent_at' => now(),
        ]);
    }

    public function canceled(): static
    {
        return $this->state(static fn (): array => [
            'status' => SubscriptionStatus::Canceled,
            'canceled_at' => now(),
            'ends_at' => now(),
        ]);
    }
}
