<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Pages\Contabilita;
use App\Filament\Resources\Invoices\Schemas\InvoiceForm;
use App\Filament\Support\ProformaActions;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Support\Exceptions\Halt;
use Filament\Schemas\Schema;

/**
 * "Nuovo proforma": the form of the invoices, with "Accettato" instead of
 * "Pagato" and its own numbering. After saving, "Documento salvato!" offers to
 * open the PDF or send it by email.
 */
class CreateProforma extends CreateInvoice
{
    protected static ?string $title = 'Nuovo proforma';

    /** The proforma just saved: a second "Crea documento" does not save it again. */
    public ?int $savedProformaId = null;

    public function create(bool $another = false): void
    {
        if ($this->savedProformaId) {
            $this->mountAction('saved', ['record' => $this->savedProformaId]);

            return;
        }

        parent::create($another);
    }

    public function form(Schema $schema): Schema
    {
        return InvoiceForm::configure($schema, Invoice::KIND_PROFORMA);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            ...parent::mutateFormDataBeforeCreate($data),
            'kind' => Invoice::KIND_PROFORMA,
            'paid' => false,
            'paid_on' => null,
        ];
    }

    protected function afterCreate(): void
    {
        parent::afterCreate();

        // Stay on the page and ask what to do next (the record is saved: Halt commits).
        $this->savedProformaId = $this->getRecord()->getKey();
        $this->js("\$wire.mountAction('saved', { record: {$this->savedProformaId} })");

        throw new Halt;
    }

    public function savedAction(): Action
    {
        return ProformaActions::saved('sendProforma');
    }

    public function sendProformaAction(): Action
    {
        return ProformaActions::send('sendProforma');
    }

    protected function getRedirectUrl(): string
    {
        return Contabilita::getUrl(['tab' => 'proforma']);
    }
}
