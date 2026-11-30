<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** VAT rate of an expense. */
enum ExpenseVatRate: int implements HasLabel
{
    case Exempt = 0;
    case MedicalDevices = 4;
    case Reduced = 10;
    case Ordinary = 22;

    public function getLabel(): string
    {
        return $this->value.'% - '.match ($this) {
            self::Exempt => 'Esente',
            self::MedicalDevices => 'Dispositivi medici',
            self::Reduced => 'Ridotta',
            self::Ordinary => 'Ordinaria',
        };
    }
}
