<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** "Notifica ogni" of a reminder: how often the notification is sent again until it is marked "Fatto". */
enum ReminderRepeat: string implements HasLabel
{
    case Never = 'never';
    case Minutes15 = '15m';
    case Minutes30 = '30m';
    case Hour = '1h';
    case Hours3 = '3h';
    case Day = '1d';
    case Week = '1w';

    public function getLabel(): string
    {
        return match ($this) {
            self::Never => 'Una sola volta',
            self::Minutes15 => 'Ogni 15 minuti',
            self::Minutes30 => 'Ogni 30 minuti',
            self::Hour => 'Ogni ora',
            self::Hours3 => 'Ogni 3 ore',
            self::Day => 'Ogni giorno',
            self::Week => 'Ogni settimana',
        };
    }

    /** Minutes between two notifications, null when it is sent only once. */
    public function minutes(): ?int
    {
        return match ($this) {
            self::Never => null,
            self::Minutes15 => 15,
            self::Minutes30 => 30,
            self::Hour => 60,
            self::Hours3 => 180,
            self::Day => 1440,
            self::Week => 10080,
        };
    }
}
