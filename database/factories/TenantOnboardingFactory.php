<?php

namespace Database\Factories;

use App\Enums\OnboardingStep;
use App\Models\Tenant;
use App\Models\TenantOnboarding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantOnboarding>
 */
class TenantOnboardingFactory extends Factory
{
    protected $model = TenantOnboarding::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'current_step' => OnboardingStep::Branding,
            'is_completed' => false,
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(static fn (): array => [
            'current_step' => OnboardingStep::Completed,
            'is_completed' => true,
            'completed_at' => now(),
        ]);
    }

    public function step(OnboardingStep $step): static
    {
        return $this->state(static fn (): array => [
            'current_step' => $step,
            'is_completed' => $step === OnboardingStep::Completed,
            'completed_at' => $step === OnboardingStep::Completed ? now() : null,
        ]);
    }
}
