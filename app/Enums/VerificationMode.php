<?php

namespace App\Enums;

enum VerificationMode: string
{
    case Automatic = 'automatic';
    case Manual = 'manual';
    case Mixed = 'mixed';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Automatic => 'Automática',
            self::Manual => 'Manual',
            self::Mixed => 'Mixta',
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
