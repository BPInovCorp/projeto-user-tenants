<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Período Experimental',
            self::Active => 'Ativa',
            self::PastDue => 'Pagamento Pendente / Expirada',
            self::Canceled => 'Cancelada',
        };
    }

    public function canAccessFeatures(): bool
    {
        return match ($this) {
            self::Trialing, self::Active => true,
            self::PastDue, self::Canceled => false,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
