<?php

namespace App\Enums;

enum ReviewItemSource: string
{
    case Automatic = 'automatic';
    case Manual = 'manual';
    case Validated = 'validated';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Automatic => 'Automático',
            self::Manual => 'Manual',
            self::Validated => 'Validado por revisor',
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
