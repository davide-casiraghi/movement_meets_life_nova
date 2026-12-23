<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\InvoiceType;
use App\Filament\Pages\Contabilita;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Models\Patient;
use App\Services\Gestionale\InvoiceCalculator;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;

/**
 * "Nuovo documento contabile". The buttons ("Indietro", "Crea documento") sit in the
 * sticky totals bar at the bottom (filament.gestionale.invoice-summary).
 */
class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    protected static ?string $title = 'Nuovo documento contabile';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Indietro')
                ->icon(Heroicon::ArrowLeft)
                ->link()
                ->color('gray')
                ->url(Contabilita::getUrl()),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * "Duplica" of Contabilità (?duplica=id): the form filled as that invoice, with the number and
     * the date of a new one, not paid. Nothing is saved until "Crea documento".
     */
    protected function afterFill(): void
    {
        // "Crea Fattura" of a patient with "Fattura elettronica" as default type: their recipient.
        $patient = Patient::find($this->data['patient_id'] ?? null);
        if ($patient && in_array($this->data['type'] ?? null, [InvoiceType::Electronic->value, InvoiceType::CreditNote->value], true)) {
            $this->data['recipient_code'] = $patient->recipient_code;
            $this->data['recipient_pec'] = $patient->pec;
        }

        $source = Invoice::query()->invoices()->with('items')->find(request()->integer('duplica'));

        if (! $source || ! auth()->user()->can('view', $source)) {
            return;
        }

        $copy = $source->only([
            'patient_id', 'type', 'payment_method', 'tax_regime', 'pension_fund',
            'contribution_enabled', 'contribution_included', 'stamp_enabled', 'stamp_charged_to_issuer', 'stamp_virtual',
            'withholding_enabled', 'withholding_type', 'withholding_reason',
            'bank_name', 'bank_holder', 'iban', 'bic', 'central_text', 'notes', 'reference_number',
        ]);
        $decimal = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',') ?: '0';

        $this->form->fill([
            ...$this->form->getRawState(),
            ...array_map(fn ($value) => $value instanceof \BackedEnum ? $value->value : $value, $copy),
            'contribution_rate' => $decimal($source->contribution_rate),
            'stamp_amount' => number_format((float) $source->stamp_amount, 2, ',', ''),
            'withholding_rate' => $decimal($source->withholding_rate),
            'withholding_base' => $source->withholding_base !== null ? number_format((float) $source->withholding_base, 2, ',', '') : null,
            'causals' => array_values($source->causals ?? []) ?: [''],
            'paid' => false,
            'paid_on' => null,
            'due_on' => null,
            'reference_date' => $source->reference_date?->format('Y-m-d'),
            'client_type' => $source->customer['client_type'] ?? 'private',
            'recipient_code' => $source->customer['recipient_code'] ?? null,
            'recipient_pec' => $source->customer['pec'] ?? null,
        ]);

        // The lines after fill(): a repeater with a relationship fills itself from it (none on a new invoice).
        $this->data['items'] = $source->items->sortBy('position')->values()->mapWithKeys(fn ($item) => [(string) \Illuminate\Support\Str::uuid() => [
                'service_id' => $item->service_id,
                'description' => $item->description,
                'unit_price' => number_format((float) $item->unit_price, 2, ',', ''),
                'quantity' => $decimal($item->quantity),
                'discount' => $decimal($item->discount),
                'vat_code' => $item->vat_code instanceof \BackedEnum ? $item->vat_code->value : $item->vat_code,
                'total' => null,
            ]])->all();

        Notification::make()->title('Copia della fattura '.$source->display_number)->body('Controlla i dati e clicca "Crea documento" per salvarla.')->info()->send();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $patient = Patient::withTrashed()->findOrFail($data['patient_id']);

        foreach (['stamp_amount', 'contribution_rate', 'withholding_rate'] as $field) {
            $data[$field] = InvoiceCalculator::number($data[$field] ?? 0);
        }

        if (empty($data['withholding_enabled'])) {
            $data['withholding_type'] = $data['withholding_reason'] = $data['withholding_base'] = null;
        } else {
            $data['withholding_base'] = InvoiceCalculator::number($data['withholding_base'] ?? 0);
        }

        // "Fattura elettronica": the recipient written in the form (not columns: in the customer).
        $type = ($data['type'] ?? null) instanceof InvoiceType ? $data['type'] : InvoiceType::tryFrom((string) ($data['type'] ?? ''));
        $recipient = in_array($type, [InvoiceType::Electronic, InvoiceType::CreditNote], true)
            ? ['client_type' => $data['client_type'] ?? 'private', 'recipient_code' => $data['recipient_code'] ?? null, 'pec' => $data['recipient_pec'] ?? null]
            : ['recipient_code' => $patient->recipient_code, 'pec' => $patient->pec];
        unset($data['client_type'], $data['recipient_code'], $data['recipient_pec']);
        if ($type !== InvoiceType::CreditNote) {
            $data['reference_number'] = $data['reference_date'] = null;
        }

        return [
            ...$data,
            'year' => CarbonImmutable::parse($data['issued_on'])->year,
            'paid_on' => ! empty($data['paid']) ? $data['paid_on'] : null,
            'causals' => array_values(array_filter($data['causals'] ?? [], 'filled')),
            // The customer as they are today: later changes to the patient do not alter the invoice.
            'customer' => [
                'person_type' => $patient->person_type?->value,
                'name' => $patient->full_name,
                'fiscal_code' => $patient->fiscal_code,
                'vat_number' => $patient->vat_number,
                ...$recipient,
                'email' => $patient->email,
                'address' => $patient->address,
                'postal_code' => $patient->postal_code,
                'city' => $patient->city,
                'province' => $patient->province,
                'country' => $patient->address_country,
            ],
        ];
    }

    protected function afterCreate(): void
    {
        $this->getRecord()->recalculate();
    }

    protected function getCreatedNotificationTitle(): string
    {
        return 'Documento '.$this->getRecord()->display_number.' creato';
    }

    protected function getRedirectUrl(): string
    {
        return Contabilita::getUrl();
    }
}
