<?php

namespace App\Filament\Support;

use App\Support\Gestionale\Studio;
use App\Mail\InvoiceMail;
use App\Mail\ProformaMail;
use App\Models\AccessLog;
use App\Models\Invoice;
use App\Services\Gestionale\ProformaPdf;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Actions of a proforma shared by "Contabilità > Proforma" and "Nuovo proforma":
 * open the PDF, send it by email, and the "Documento salvato!" choice; and the same
 * "Apri PDF" and "Invia fattura" of the invoices (Contabilità > Fatture Attive).
 */
class ProformaActions
{
    public static function pdfUrl(Invoice $proforma): string
    {
        return route('filament.gestionale.proforma.pdf', ['invoice' => $proforma]);
    }

    /** "Apri PDF" of an invoice (Contabilità > Fatture Attive). */
    public static function invoicePdfUrl(Invoice $invoice): string
    {
        return route('filament.gestionale.invoice.pdf', ['invoice' => $invoice]);
    }

    /**
     * "Invia fattura" (Contabilità > Fatture Attive): the same "Invio documento per email" of a
     * proforma, with the PDF of the invoice.
     */
    public static function sendInvoice(string $name): Action
    {
        return Action::make($name)
            ->label('Invia fattura')
            ->icon(Heroicon::Envelope)
            ->modalHeading('Invio documento per email')
            ->modalWidth(Width::Large)
            ->extraModalWindowAttributes(['class' => 'gest-send-modal'])
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->fillForm(fn (?Model $record, array $arguments) => ['email' => self::resolve($record, $arguments)?->customer['email'] ?? null])
            ->schema(fn (?Model $record, array $arguments) => self::sendSchema(self::resolve($record, $arguments)))
            ->action(function (array $data, ?Model $record, array $arguments): void {
                $record = self::resolve($record, $arguments);
                abort_unless($record && ! $record->isProforma() && auth()->user()->can('view', $record), 404);

                try {
                    Mail::to($data['email'])->send(new InvoiceMail(
                        ProformaPdf::title($record),
                        $record->display_number,
                        $record->customer['name'] ?? '',
                        self::practitioner(),
                        ProformaPdf::render($record),
                        ProformaPdf::filename($record),
                    ));
                } catch (Throwable $exception) {
                    report($exception);
                    Notification::make()->title('Invio non riuscito')->body("Controlla l'indirizzo e riprova più tardi.")->danger()->send();

                    return;
                }

                $record->forceFill(['sent_at' => now()])->saveQuietly();
                AccessLog::record('invoice_sent', $record->patient, ['invoice' => $record->display_number]);

                Notification::make()->title("Fattura {$record->display_number} inviata")->body("Inviata a {$data['email']}.")->success()->send();
            });
    }

    /**
     * "Invio documento per email": the address of the patient, editable. The
     * proforma is the table record, or the "record" argument (its id).
     */
    public static function send(string $name): Action
    {
        return Action::make($name)
            ->label('Invia proforma')
            ->icon(Heroicon::Envelope)
            ->modalHeading('Invio documento per email')
            ->modalWidth(Width::Large)
            ->extraModalWindowAttributes(['class' => 'gest-send-modal'])
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->fillForm(fn (?Model $record, array $arguments) => ['email' => self::resolve($record, $arguments)?->customer['email'] ?? null])
            ->schema(fn (?Model $record, array $arguments) => self::sendSchema(self::resolve($record, $arguments)))
            ->action(function (array $data, ?Model $record, array $arguments): void {
                $record = self::resolve($record, $arguments);
                abort_unless($record?->isProforma() && auth()->user()->can('view', $record), 404);

                $practitioner = self::practitioner();

                try {
                    Mail::to($data['email'])->send(new ProformaMail(
                        $record->display_number,
                        $record->customer['name'] ?? '',
                        $practitioner,
                        ProformaPdf::render($record),
                        ProformaPdf::filename($record),
                    ));
                } catch (Throwable $exception) {
                    report($exception);
                    Notification::make()->title('Invio non riuscito')->body("Controlla l'indirizzo e riprova più tardi.")->danger()->send();

                    return;
                }

                $record->forceFill(['sent_at' => now()])->saveQuietly();
                AccessLog::record('proforma_sent', $record->patient, ['proforma' => $record->display_number]);

                Notification::make()->title("Proforma {$record->display_number} inviato")->body("Inviato a {$data['email']}.")->success()->send();
            });
    }

    /** "Documento salvato! Cosa vuoi fare adesso?" after creating a proforma. */
    public static function saved(string $sendActionName): Action
    {
        return Action::make('saved')
            ->modalHeading('Documento salvato!')
            ->modalDescription('Cosa vuoi fare adesso?')
            ->modalIcon(Heroicon::Check)
            ->modalIconColor('success')
            ->modalAlignment(Alignment::Center)
            ->modalWidth(Width::Medium)
            ->extraModalWindowAttributes(['class' => 'gest-saved-modal'])
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->modalContent(fn (array $arguments) => view('filament.gestionale.proforma-saved', [
                'proforma' => Invoice::find($arguments['record'] ?? null),
                'sendAction' => $sendActionName,
            ]));
    }

    /** The address and "Invia" of "Invio documento per email". */
    private static function sendSchema(?Invoice $document): array
    {
        return [
            View::make('filament.gestionale.proforma-send-summary')
                ->viewData(['proforma' => $document]),
            Grid::make(['default' => 4])
                ->schema([
                    TextInput::make('email')
                        ->hiddenLabel()
                        ->placeholder('Email del paziente')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(3),
                    View::make('filament.gestionale.proforma-send-button'),
                ]),
            Text::make("NOTA: Qualora l'email non arrivi a destinazione, ricordati di controllare nella cartella spam.")
                ->size('xs')
                ->color('gray'),
            ];
    }

    private static function practitioner(): string
    {
        return trim(Studio::config()['title'].' '.(Studio::config()['practitioner'] ?: auth()->user()->getFilamentName()));
    }

    private static function resolve(?Model $record, array $arguments): ?Invoice
    {
        return $record instanceof Invoice ? $record : Invoice::find($arguments['record'] ?? null);
    }
}
