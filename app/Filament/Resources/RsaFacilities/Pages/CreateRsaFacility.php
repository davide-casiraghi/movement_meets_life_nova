<?php

namespace App\Filament\Resources\RsaFacilities\Pages;

use App\Filament\Resources\RsaFacilities\RsaFacilityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRsaFacility extends CreateRecord
{
    protected static string $resource = RsaFacilityResource::class;

    protected static ?string $title = 'Nuova RSA';

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return RsaFacilityResource::getUrl('index');
    }
}
