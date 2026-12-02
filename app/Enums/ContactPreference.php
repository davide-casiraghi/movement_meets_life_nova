<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** How the patient prefers to be contacted ("Come preferisci essere contattato"). */
enum ContactPreference: string implements HasLabel
{
    case Email = 'email';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
    case Any = 'any';

    public function getLabel(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Phone => 'Chiamata telefonica',
            self::WhatsApp => 'Whatsapp',
            self::Any => 'Tutte queste opzioni vanno bene per me',
        };
    }
}
