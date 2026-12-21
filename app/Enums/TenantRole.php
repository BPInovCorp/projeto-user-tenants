<?php

namespace App\Enums;

enum TenantRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Proprietário',
            self::Admin => 'Administrador',
            self::Member => 'Membro',
            self::Viewer => 'Visualizador',
        };
    }

    public function allowsPermission(TenantPermission $permission): bool
    {
        return match ($this) {
            self::Owner => true,
            self::Admin => $permission !== TenantPermission::TenantDelete,
            self::Member => match ($permission) {
                TenantPermission::TenantView,
                TenantPermission::SettingsView,
                TenantPermission::MembersView => true,
                default => false,
            },
            self::Viewer => match ($permission) {
                TenantPermission::TenantView,
                TenantPermission::SettingsView => true,
                default => false,
            },
        };
    }
}
