<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** "TipoSpesa" codes of the Sistema Tessera Sanitaria (730 precompilato). */
enum TsExpenseType: string implements HasLabel
{
    case Ticket = 'TK';
    case Drug = 'FC';
    case VeterinaryDrug = 'FV';
    case MedicalDevice = 'AD';
    case Ecg = 'AS';
    case Specialist = 'SR';
    case Spa = 'CT';
    case Prosthetics = 'PI';
    case CosmeticSurgery = 'IC';
    case Other = 'AA';
    case Veterinary = 'SV';
    case HealthServices = 'SP';

    public function getLabel(): string
    {
        return $this->value.' - '.match ($this) {
            self::Ticket => 'Ticket',
            self::Drug => 'Farmaco',
            self::VeterinaryDrug => 'Farmaco per uso veterinario',
            self::MedicalDevice => 'Acquisto/affitto di dispositivo medico',
            self::Ecg => 'Spese sanitarie relative ad ECG o simili',
            self::Specialist => 'Prestazioni sanitarie: assistenza specialistica ambulatoriale esclusi interventi di chirurgia estetica',
            self::Spa => 'Cure Termali',
            self::Prosthetics => 'Protesica e integrativa',
            self::CosmeticSurgery => 'Prestazioni di chirurgia estetica e di medicina estetica',
            self::Other => 'Altre spese',
            self::Veterinary => 'Spese veterinarie',
            self::HealthServices => 'Prestazioni sanitarie',
        };
    }
}
