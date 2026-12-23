<?php

namespace App\Models;

use App\Enums\SubscriptionAuditAction;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SubscriptionAuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $subscription_id
 * @property int|null $user_id
 * @property SubscriptionAuditAction $action
 * @property int|null $from_plan_id
 * @property int|null $to_plan_id
 * @property int $prorated_amount_cents
 * @property string $currency
 * @property string|null $description
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property-read Subscription|null $subscription
 * @property-read User|null $user
 * @property-read Plan|null $fromPlan
 * @property-read Plan|null $toPlan
 */
#[Fillable([
    'tenant_id',
    'subscription_id',
    'user_id',
    'action',
    'from_plan_id',
    'to_plan_id',
    'prorated_amount_cents',
    'currency',
    'description',
    'metadata',
    'created_at',
])]
class SubscriptionAuditLog extends Model
{
    /** @use HasFactory<SubscriptionAuditLogFactory> */
    use BelongsToTenant, HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function fromPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'from_plan_id');
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function toPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'to_plan_id');
    }

    public function formattedProratedAmount(): string
    {
        $prefix = $this->prorated_amount_cents > 0 ? '+' : '';
        $amount = number_format($this->prorated_amount_cents / 100, 2, ',', ' ');
        $symbol = $this->currency === 'EUR' ? '€' : $this->currency;

        return $prefix.$amount.' '.$symbol;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subscription_id' => 'integer',
            'user_id' => 'integer',
            'action' => SubscriptionAuditAction::class,
            'from_plan_id' => 'integer',
            'to_plan_id' => 'integer',
            'prorated_amount_cents' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
