<?php

namespace App\Enums;

enum AcademicPeriodStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Closed = 'closed';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planificado',
            self::Active => 'En curso',
            self::Closed => 'Cerrado',
        };
    }

    /**
     * Options for select inputs.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
