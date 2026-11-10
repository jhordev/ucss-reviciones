<?php

namespace App\Enums;

enum ObservationStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case PartiallyResolved = 'partially_resolved';
    case Resolved = 'resolved';
    case NotResolved = 'not_resolved';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de subsanación',
            self::InProgress => 'En proceso',
            self::PartiallyResolved => 'Parcialmente subsanada',
            self::Resolved => 'Subsanada',
            self::NotResolved => 'No subsanada',
        };
    }

    /**
     * Whether the observation still requires verification.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::InProgress, self::PartiallyResolved, self::NotResolved], true);
    }

    /**
     * Raw values of the statuses that still require verification.
     *
     * @return list<string>
     */
    public static function openValues(): array
    {
        return array_values(array_map(
            fn (self $case): string => $case->value,
            array_filter(self::cases(), fn (self $case): bool => $case->isOpen()),
        ));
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
