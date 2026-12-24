<?php

namespace App\Filament\Resources\RsaFacilities\Pages;

use App\Filament\Resources\RsaFacilities\RsaFacilityResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRsaFacility extends EditRecord
{
    protected static string $resource = RsaFacilityResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->hidden(fn () => $this->getRecord()->days()->exists())];
    }

    protected function getRedirectUrl(): string
    {
        return RsaFacilityResource::getUrl('index');
    }
}
