<?php

namespace App\Policies;

use App\Enums\TenantPermission;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Tenant $tenant): Response
    {
        if (! $user->canAccessTenant($tenant)) {
            return Response::deny('Não tem autorização para aceder a este tenant.');
        }

        if ($tenant->isOwnedBy($user) || $user->hasTenantPermission($tenant, TenantPermission::TenantView)) {
            return Response::allow();
        }

        return Response::deny('Não tem autorização para visualizar este tenant.');
    }

    public function create(User $user): Response
    {
        if ($user->can_create_tenants) {
            return Response::allow();
        }

        return Response::deny('Não tem autorização para criar novos tenants.');
    }

    public function update(User $user, Tenant $tenant): Response
    {
        if (! $user->canAccessTenant($tenant)) {
            return Response::deny('Não tem autorização para aceder a este tenant.');
        }

        if ($tenant->isOwnedBy($user) || $user->hasTenantPermission($tenant, TenantPermission::TenantUpdate)) {
            return Response::allow();
        }

        return Response::deny('Não tem autorização para atualizar este tenant.');
    }

    public function delete(User $user, Tenant $tenant): Response
    {
        if ($tenant->isOwnedBy($user) && $tenant->hasActiveMember($user)) {
            return Response::allow();
        }

        return Response::deny('Apenas o proprietário pode eliminar este tenant.');
    }

    public function switch(User $user, Tenant $tenant): Response
    {
        if (! $tenant->is_active) {
            return Response::deny('Tenant não encontrado ou inativo.');
        }

        if (! $user->canAccessTenant($tenant)) {
            return Response::deny('Não tem autorização para aceder a este tenant.');
        }

        return Response::allow();
    }

    public function manageSettings(User $user, Tenant $tenant): Response
    {
        if (! $user->canAccessTenant($tenant)) {
            return Response::deny('Não tem autorização para aceder a este tenant.');
        }

        if ($tenant->isOwnedBy($user) || $user->hasTenantPermission($tenant, TenantPermission::SettingsUpdate)) {
            return Response::allow();
        }

        return Response::deny('Não tem autorização para alterar as configurações deste tenant.');
    }
}
