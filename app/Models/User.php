<?php

namespace App\Models;

use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $can_create_tenants
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'can_create_tenants'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /**
     * @return HasMany<Tenant, $this>
     */
    public function ownedTenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<Tenant, $this>
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user')
            ->withPivot(['role', 'permissions', 'is_active', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Tenant, $this>
     */
    public function accessibleTenants(): BelongsToMany
    {
        return $this->tenants()
            ->where('tenants.is_active', true)
            ->wherePivot('is_active', true);
    }

    /**
     * @return HasMany<TenantMembership, $this>
     */
    public function tenantMemberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    public function membershipForTenant(Tenant $tenant): ?TenantMembership
    {
        return $tenant->membershipFor($this);
    }

    public function roleInTenant(Tenant $tenant): ?TenantRole
    {
        $membership = $this->membershipForTenant($tenant);

        if ($membership === null || ! $membership->is_active) {
            return null;
        }

        return $membership->role;
    }

    public function canAccessTenant(Tenant $tenant): bool
    {
        return $tenant->is_active && $tenant->hasActiveMember($this);
    }

    public function hasTenantPermission(Tenant $tenant, TenantPermission $permission): bool
    {
        if (! $tenant->is_active) {
            return false;
        }

        $membership = $this->membershipForTenant($tenant);

        if ($membership === null || ! $membership->is_active) {
            return false;
        }

        if ($tenant->isOwnedBy($this) && $membership->role === TenantRole::Owner) {
            return true;
        }

        return $membership->hasPermission($permission);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'can_create_tenants' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
