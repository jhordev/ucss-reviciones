<?php

namespace App\Enums;

enum EvidenceType: string
{
    case File = 'file';
    case Link = 'link';
    case MoodleResource = 'moodle_resource';
    case Note = 'note';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::File => 'Archivo',
            self::Link => 'Enlace',
            self::MoodleResource => 'Recurso de Moodle',
            self::Note => 'Nota',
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
