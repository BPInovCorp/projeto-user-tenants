<?php

namespace App\Enums;

enum TenantPermission: string
{
    case TenantView = 'tenant.view';
    case TenantUpdate = 'tenant.update';
    case TenantDelete = 'tenant.delete';
    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';
    case MembersView = 'members.view';
    case MembersManage = 'members.manage';

    public function label(): string
    {
        return match ($this) {
            self::TenantView => 'Visualizar tenant',
            self::TenantUpdate => 'Atualizar tenant',
            self::TenantDelete => 'Eliminar tenant',
            self::SettingsView => 'Visualizar configurações',
            self::SettingsUpdate => 'Atualizar configurações',
            self::MembersView => 'Visualizar membros',
            self::MembersManage => 'Gerir membros e permissões',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases(),
        );
    }
}
