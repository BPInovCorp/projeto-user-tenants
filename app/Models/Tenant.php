<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property string $slug
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['owner_id', 'name', 'slug', 'is_active'])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasOne<TenantSetting, $this>
     */
    public function setting(): HasOne
    {
        return $this->hasOne(TenantSetting::class);
    }

    /**
     * @return HasOne<TenantOnboarding, $this>
     */
    public function onboarding(): HasOne
    {
        return $this->hasOne(TenantOnboarding::class);
    }

    /**
     * @return HasMany<TenantChecklistItem, $this>
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(TenantChecklistItem::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    /**
     * @return HasMany<SubscriptionAuditLog, $this>
     */
    public function subscriptionAuditLogs(): HasMany
    {
        return $this->hasMany(SubscriptionAuditLog::class)->orderByDesc('created_at');
    }

    public function activeSubscription(): ?Subscription
    {
        $current = $this->subscription;

        if ($current instanceof Subscription && $current->active()) {
            return $current;
        }

        return null;
    }

    public function currentPlan(): ?Plan
    {
        return $this->activeSubscription()?->plan;
    }

    /**
     * @return HasMany<TenantMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_user')
            ->withPivot(['role', 'permissions', 'is_active', 'joined_at'])
            ->withTimestamps();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function membershipFor(User $user): ?TenantMembership
    {
        return TenantMembership::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $this->id)
            ->where('user_id', $user->id)
            ->first();
    }

    public function hasActiveMember(User $user): bool
    {
        $membership = $this->membershipFor($user);

        return $membership !== null && $membership->is_active;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
