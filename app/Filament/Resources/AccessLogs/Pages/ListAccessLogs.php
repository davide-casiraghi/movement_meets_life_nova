<?php

namespace App\Filament\Resources\AccessLogs\Pages;

use App\Filament\Pages\Impostazioni;
use App\Filament\Resources\AccessLogs\AccessLogResource;
use Filament\Resources\Pages\ListRecords;

/** The old address of the Registro accessi: now the "Registro accessi" tab of the Impostazioni. */
class ListAccessLogs extends ListRecords
{
    protected static string $resource = AccessLogResource::class;

    public function mount(): void
    {
        $this->redirect(Impostazioni::getUrl(['tab' => 'accessi']));
    }
}
