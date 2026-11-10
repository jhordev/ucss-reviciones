<?php

namespace App\Enums;

enum MoodleSyncStatus: string
{
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'En curso',
            self::Succeeded => 'Completada',
            self::Failed => 'Fallida',
        };
    }
}
