<?php

namespace App\Enums;

enum PlanFeature: string
{
    case AdvancedBranding = 'advanced_branding';
    case AuditLogs = 'audit_logs';
    case ApiAccess = 'api_access';
    case PrioritySupport = 'priority_support';
    case ExportReports = 'export_reports';

    public function label(): string
    {
        return match ($this) {
            self::AdvancedBranding => 'Personalização Avançada de Branding',
            self::AuditLogs => 'Histórico e Logs de Auditoria',
            self::ApiAccess => 'Acesso Total à API REST',
            self::PrioritySupport => 'Suporte Técnico Prioritário',
            self::ExportReports => 'Exportação Avançada de Relatórios',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::AdvancedBranding => 'Personalização do logótipo, temas exclusivos e paletas de cores à medida.',
            self::AuditLogs => 'Registo detalhado de todas as alterações, acessos e operações críticas de auditoria.',
            self::ApiAccess => 'Integração externa automatizada com autenticação por token e cabeçalho de tenant.',
            self::PrioritySupport => 'Atendimento dedicado com tempo de resposta garantido.',
            self::ExportReports => 'Extração de métricas de utilização e relatórios operacionais em múltiplos formatos.',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $feature): string => $feature->value,
            self::cases(),
        );
    }
}
