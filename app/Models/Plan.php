<?php

namespace App\Models;

use App\Enums\PlanFeature;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $price_cents
 * @property string $currency
 * @property string $billing_period
 * @property bool $is_active
 * @property int $sort_order
 * @property int|null $max_users
 * @property int $max_storage_mb
 * @property int $trial_days
 * @property array<int, string>|null $features
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name',
    'slug',
    'description',
    'price_cents',
    'currency',
    'billing_period',
    'is_active',
    'sort_order',
    'max_users',
    'max_storage_mb',
    'trial_days',
    'features',
])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function hasFeature(PlanFeature $feature): bool
    {
        if ($this->features === null) {
            return false;
        }

        return in_array($feature->value, $this->features, true);
    }

    public function hasUnlimitedUsers(): bool
    {
        return $this->max_users === null;
    }

    public function formattedPrice(): string
    {
        $amount = number_format($this->price_cents / 100, 2, ',', ' ');

        return $amount.' €';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'max_users' => 'integer',
            'max_storage_mb' => 'integer',
            'trial_days' => 'integer',
            'features' => 'array',
        ];
    }
}
