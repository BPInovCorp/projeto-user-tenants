<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $plan_id
 * @property int|null $pending_plan_id
 * @property SubscriptionStatus $status
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $trial_warning_sent_at
 * @property Carbon $starts_at
 * @property Carbon|null $current_period_starts_at
 * @property Carbon|null $current_period_ends_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $canceled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Plan|null $plan
 * @property-read Plan|null $pendingPlan
 */
#[Fillable([
    'tenant_id',
    'plan_id',
    'pending_plan_id',
    'status',
    'trial_ends_at',
    'trial_warning_sent_at',
    'starts_at',
    'current_period_starts_at',
    'current_period_ends_at',
    'ends_at',
    'canceled_at',
])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function pendingPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'pending_plan_id');
    }

    /**
     * @return HasMany<SubscriptionAuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(SubscriptionAuditLog::class)->orderByDesc('created_at');
    }

    public function hasPendingDowngrade(): bool
    {
        return $this->pending_plan_id !== null;
    }

    public function isCanceled(): bool
    {
        return $this->canceled_at !== null;
    }

    public function onTrial(): bool
    {
        return $this->status === SubscriptionStatus::Trialing
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    public function hasExpiredTrial(): bool
    {
        return $this->status === SubscriptionStatus::Trialing
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isPast();
    }

    public function trialDaysRemaining(): int
    {
        if (! $this->onTrial() || $this->trial_ends_at === null) {
            return 0;
        }

        return (int) max(0, now()->diffInDays($this->trial_ends_at, false) + 1);
    }

    public function active(): bool
    {
        if ($this->onTrial()) {
            return true;
        }

        if ($this->status === SubscriptionStatus::PastDue) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return false;
        }

        if ($this->status === SubscriptionStatus::Active) {
            return true;
        }

        if ($this->status === SubscriptionStatus::Canceled && $this->ends_at !== null && $this->ends_at->isFuture()) {
            return true;
        }

        return false;
    }

    public function cancel(): void
    {
        $this->update([
            'status' => SubscriptionStatus::Canceled,
            'canceled_at' => now(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan_id' => 'integer',
            'pending_plan_id' => 'integer',
            'status' => SubscriptionStatus::class,
            'trial_ends_at' => 'datetime',
            'trial_warning_sent_at' => 'datetime',
            'starts_at' => 'datetime',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'ends_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }
}
