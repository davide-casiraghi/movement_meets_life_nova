<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Categories of the practice expenses ("Contabilità > Spese"). */
enum ExpenseCategory: string implements HasLabel
{
    case Rent = 'rent';
    case Utilities = 'utilities';
    case MedicalSupplies = 'medical_supplies';
    case Software = 'software';
    case Training = 'training';
    case Marketing = 'marketing';
    case Transport = 'transport';
    case Insurance = 'insurance';
    case Other = 'other';

    public function getLabel(): string
    {
        return $this->emoji().' '.$this->name();
    }

    public function name(): string
    {
        return match ($this) {
            self::Rent => 'Affitto',
            self::Utilities => 'Utenze',
            self::MedicalSupplies => 'Materiali Sanitari',
            self::Software => 'Software',
            self::Training => 'Formazione',
            self::Marketing => 'Marketing',
            self::Transport => 'Trasporti',
            self::Insurance => 'Assicurazioni',
            self::Other => 'Altro',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Rent => '🏢',
            self::Utilities => '⚡',
            self::MedicalSupplies => '🏥',
            self::Software => '💻',
            self::Training => '📚',
            self::Marketing => '📢',
            self::Transport => '🚗',
            self::Insurance => '🛡️',
            self::Other => '📋',
        };
    }
}
