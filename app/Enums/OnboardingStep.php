<?php

namespace App\Enums;

enum OnboardingStep: string
{
    case Branding = 'branding';
    case Team = 'team';
    case Checklist = 'checklist';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Branding => 'Identidade e Branding',
            self::Team => 'Convite da Equipa',
            self::Checklist => 'Checklist de Configuração',
            self::Completed => 'Onboarding Concluído',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Branding => self::Team,
            self::Team => self::Checklist,
            self::Checklist => self::Completed,
            self::Completed => null,
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::Branding => 1,
            self::Team => 2,
            self::Checklist => 3,
            self::Completed => 4,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $step): string => $step->value,
            self::cases(),
        );
    }
}
