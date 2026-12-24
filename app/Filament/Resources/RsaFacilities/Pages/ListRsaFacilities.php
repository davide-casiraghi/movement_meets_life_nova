<?php

namespace App\Filament\Resources\RsaFacilities\Pages;

use App\Filament\Resources\RsaFacilities\RsaFacilityResource;
use App\Models\RsaFacility;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/** "Clienti › Anagrafica RSA" (the tabs are the clients-tabs view, a render hook). */
class ListRsaFacilities extends ListRecords
{
    protected static string $resource = RsaFacilityResource::class;

    protected static ?string $title = 'Clienti';

    public function getSubheading(): string
    {
        return '#'.RsaFacility::count().' Totale RSA';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Aggiungi RSA'),
        ];
    }
}
