<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\InvoiceType;
use App\Filament\Pages\Contabilita;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\RsaDay;
use App\Models\RsaFacility;
use App\Services\Gestionale\RsaBilling;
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
        if ($this->fillFromRsaMonth()) {
            return;
        }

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
            'patient_id', 'rsa_facility_id', 'type', 'payment_method', 'tax_regime', 'pension_fund',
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
            'bill_to' => $source->rsa_facility_id ? 'rsa' : 'patient',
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

    /**
     * "Fattura il mese" of Giornate RSA (?rsa=id&mese=2026-12): the invoice of the days of that month
     * not billed yet, filled as an RSA wants it (RsaBilling). Nothing is saved until "Crea documento".
     */
    private function fillFromRsaMonth(): bool
    {
        $rsa = RsaFacility::find(request()->integer('rsa'));

        if (! $rsa || ! auth()->user()->can('viewAny', RsaDay::class) || ! preg_match('/^(\d{4})-(\d{2})$/', (string) request()->query('mese'), $m)) {
            return false;
        }

        $data = RsaBilling::formData($rsa, (int) $m[1], (int) $m[2]);
        $label = RsaBilling::monthLabel((int) $m[1], (int) $m[2]);

        if (! $data) {
            Notification::make()->title("Nessuna giornata da fatturare a {$rsa->name} in ".mb_strtolower($label))->warning()->send();

            return true;
        }

        $items = $data['items'];
        unset($data['items']);
        $this->form->fill([...$this->form->getRawState(), ...$data]);
        $this->data['items'] = $items;

        Notification::make()
            ->title("Fattura di {$label} per {$rsa->name}")
            ->body('Controlla i dati e clicca "Crea documento": le giornate del mese diventeranno fatturate.')
            ->info()
            ->send();

        return true;
    }

    /** The customer: the RSA, or the patient. */
    private function customer(array $data, array $recipient): array
    {
        if (($data['bill_to'] ?? 'patient') === 'rsa') {
            $rsa = RsaFacility::findOrFail($data['rsa_facility_id']);

            return [
                'person_type' => 'company',
                'name' => $rsa->name,
                'fiscal_code' => $rsa->fiscal_code,
                'vat_number' => $rsa->vat_number,
                ...$recipient,
                'cig' => $rsa->cig,
                'email' => $rsa->email,
                'address' => $rsa->address,
                'postal_code' => $rsa->postal_code,
                'city' => $rsa->city,
                'province' => $rsa->province,
                'country' => $rsa->country,
            ];
        }

        $patient = Patient::withTrashed()->findOrFail($data['patient_id']);

        return [
            'person_type' => $patient->person_type?->value,
            'name' => $patient->full_name,
            'fiscal_code' => $patient->fiscal_code,
            'vat_number' => $patient->vat_number,
            ...($recipient ?: ['recipient_code' => $patient->recipient_code, 'pec' => $patient->pec]),
            'email' => $patient->email,
            'address' => $patient->address,
            'postal_code' => $patient->postal_code,
            'city' => $patient->city,
            'province' => $patient->province,
            'country' => $patient->address_country,
        ];
    }

    /** The days to link after the creation ("Fattura il mese"). */
    private array $rsaDayIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $toRsa = ($data['bill_to'] ?? 'patient') === 'rsa';
        $this->rsaDayIds = $toRsa ? array_map('intval', array_filter(explode(',', (string) ($data['rsa_day_ids'] ?? '')))) : [];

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
            : [];
        $customer = $this->customer($data, $recipient);
        unset($data['client_type'], $data['recipient_code'], $data['recipient_pec'], $data['bill_to'], $data['rsa_day_ids']);
        $data['patient_id'] = $toRsa ? null : ($data['patient_id'] ?? null);
        $data['rsa_facility_id'] = $toRsa ? ($data['rsa_facility_id'] ?? null) : null;
        if ($type !== InvoiceType::CreditNote) {
            $data['reference_number'] = $data['reference_date'] = null;
        }

        return [
            ...$data,
            'year' => CarbonImmutable::parse($data['issued_on'])->year,
            'paid_on' => ! empty($data['paid']) ? $data['paid_on'] : null,
            'causals' => array_values(array_filter($data['causals'] ?? [], 'filled')),
            // The customer as they are today: later changes to the patient or the RSA do not alter the invoice.
            'customer' => $customer,
        ];
    }

    protected function afterCreate(): void
    {
        $invoice = $this->getRecord();
        $invoice->recalculate();

        if ($invoice->type === InvoiceType::CreditNote) {
            // A credit note of an RSA invoice: its days are to bill again.
            if ($cancelled = RsaBilling::releaseByCreditNote($invoice)) {
                Notification::make()->title("Le giornate della fattura {$cancelled->display_number} tornano da fatturare")->info()->send();
            }
        } elseif ($this->rsaDayIds) {
            RsaBilling::link($invoice, $this->rsaDayIds);
        }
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
