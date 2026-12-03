<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Reviewer = 'reviewer';
    case Coordinator = 'coordinator';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Reviewer => 'Revisor académico',
            self::Coordinator => 'Coordinador de filial',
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
