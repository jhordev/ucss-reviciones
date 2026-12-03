<?php

namespace App\Enums;

enum EmailStatus: string
{
    case Sent = 'sent';
    case Failed = 'failed';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Enviado',
            self::Failed => 'Fallido',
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
