<?php

namespace App\Enums;

enum ChecklistKey: string
{
    case OrganizationCreated = 'organization_created';
    case BrandingConfigured = 'branding_configured';
    case PreferencesConfigured = 'preferences_configured';
    case InviteFirstMember = 'invite_first_member';
    case ExploreDashboard = 'explore_dashboard';

    public function title(): string
    {
        return match ($this) {
            self::OrganizationCreated => 'Organização criada com sucesso',
            self::BrandingConfigured => 'Personalizar identidade e branding',
            self::PreferencesConfigured => 'Definir preferências regionais e tema',
            self::InviteFirstMember => 'Convidar o primeiro membro de equipa',
            self::ExploreDashboard => 'Explorar o painel principal da organização',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::OrganizationCreated => 'Estrutura base da organização e associação inicial aprovisionadas.',
            self::BrandingConfigured => 'Defina as cores corporativas e o logótipo da organização.',
            self::PreferencesConfigured => 'Ajuste fuso horário, idioma e opções visuais padrão.',
            self::InviteFirstMember => 'Adicione um colaborador atribuindo-lhe a função e permissões adequadas.',
            self::ExploreDashboard => 'Aceda à visão geral do backoffice e indicadores do tenant ativo.',
        };
    }

    public function defaultOrder(): int
    {
        return match ($this) {
            self::OrganizationCreated => 10,
            self::BrandingConfigured => 20,
            self::PreferencesConfigured => 30,
            self::InviteFirstMember => 40,
            self::ExploreDashboard => 50,
        };
    }

    public function defaultActionUrl(): string
    {
        return match ($this) {
            self::OrganizationCreated => '/tenants',
            self::BrandingConfigured => '/tenant/settings',
            self::PreferencesConfigured => '/tenant/settings',
            self::InviteFirstMember => '/tenant/members',
            self::ExploreDashboard => '/dashboard',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $key): string => $key->value,
            self::cases(),
        );
    }
}
