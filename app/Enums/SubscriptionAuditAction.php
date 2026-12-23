<?php

namespace App\Enums;

enum SubscriptionAuditAction: string
{
    case TrialStarted = 'trial_started';
    case Upgraded = 'upgraded';
    case DowngradeScheduled = 'downgrade_scheduled';
    case DowngradeApplied = 'downgrade_applied';
    case Canceled = 'canceled';
    case TrialExpired = 'trial_expired';

    public function label(): string
    {
        return match ($this) {
            self::TrialStarted => 'Período experimental iniciado',
            self::Upgraded => 'Upgrade de plano efetuado',
            self::DowngradeScheduled => 'Downgrade de plano agendado',
            self::DowngradeApplied => 'Downgrade de plano aplicado',
            self::Canceled => 'Subscrição cancelada',
            self::TrialExpired => 'Período experimental expirado',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $action): string => $action->value,
            self::cases(),
        );
    }
}
