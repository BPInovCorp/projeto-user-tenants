<?php

namespace App\Models;

use App\Enums\OnboardingStep;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TenantOnboardingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property OnboardingStep $current_step
 * @property bool $is_completed
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'tenant_id',
    'current_step',
    'is_completed',
    'completed_at',
])]
class TenantOnboarding extends Model
{
    /** @use HasFactory<TenantOnboardingFactory> */
    use BelongsToTenant, HasFactory;

    public function complete(): void
    {
        $this->forceFill([
            'is_completed' => true,
            'completed_at' => $this->completed_at ?? now(),
            'current_step' => OnboardingStep::Completed,
        ])->save();
    }

    public function setStep(OnboardingStep $step): void
    {
        $this->update([
            'current_step' => $step,
            'is_completed' => $step === OnboardingStep::Completed,
            'completed_at' => $step === OnboardingStep::Completed ? ($this->completed_at ?? now()) : null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_step' => OnboardingStep::class,
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }
}
