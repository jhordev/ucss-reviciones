<?php

namespace App\Enums;

/**
 * How a rated criterion is reported to the teacher, based on the scale of the review:
 * highest value = complies, lowest value = does not comply, anything between = partial.
 */
enum ComplianceLevel: string
{
    case Complies = 'complies';
    case Partial = 'partial';
    case NotComplies = 'not_complies';

    public function label(): string
    {
        return match ($this) {
            self::Complies => 'Cumple',
            self::Partial => 'Cumple parcialmente',
            self::NotComplies => 'No cumple',
        };
    }
}
