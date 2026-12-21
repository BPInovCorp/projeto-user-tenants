<?php

namespace App\Models;

use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $user_id
 * @property TenantRole $role
 * @property array<int, string>|null $permissions
 * @property bool $is_active
 * @property Carbon|null $joined_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'tenant_id',
    'user_id',
    'role',
    'permissions',
    'is_active',
    'joined_at',
])]
class TenantMembership extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_user';

    protected static function booted(): void
    {
        static::saving(static function (self $membership): void {
            if ($membership->permissions === null) {
                return;
            }

            $allowed = [];

            foreach ($membership->permissions as $permissionValue) {
                $permission = TenantPermission::tryFrom($permissionValue);

                if ($permission !== null && $membership->role->allowsPermission($permission)) {
                    $allowed[] = $permission->value;
                }
            }

            $membership->permissions = array_values(array_unique($allowed));
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasPermission(TenantPermission $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->role === TenantRole::Owner) {
            return true;
        }

        if (! $this->role->allowsPermission($permission)) {
            return false;
        }

        if ($this->permissions === null) {
            return true;
        }

        return in_array($permission->value, $this->permissions, true);
    }

    /**
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        if (! $this->is_active) {
            return [];
        }

        $permissions = [];

        foreach (TenantPermission::cases() as $permission) {
            if ($this->hasPermission($permission)) {
                $permissions[] = $permission->value;
            }
        }

        return $permissions;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => TenantRole::class,
            'permissions' => 'array',
            'is_active' => 'boolean',
            'joined_at' => 'datetime',
        ];
    }
}
