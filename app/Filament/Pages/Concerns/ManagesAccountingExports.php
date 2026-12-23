<?php

namespace App\Filament\Pages\Concerns;

use App\Jobs\BuildAccountingExport;
use App\Models\AccessLog;
use App\Models\AccountingExport;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

/**
 * "Esporta documenti contabili" of Contabilità (menu ⋮ next to "Nuova fattura"): a popup with
 * "Nuova richiesta" (documents, period, format) and "Le mie richieste" (the files of the last
 * AccountingExport::DAYS days, to download). The file is made after the response (BuildAccountingExport).
 */
trait ManagesAccountingExports
{
    public string $exportTab = 'new';

    public string $exportDocuments = 'active';

    public string $exportFormat = 'pdf';

    public ?string $exportStart = null;

    public ?string $exportEnd = null;

    public function openExport(): void
    {
        $this->resetErrorBag();
        $this->exportTab = 'new';
        $this->exportDocuments = 'active';
        $this->exportFormat = 'pdf';
        $this->setExportPeriod('year');
        $this->dispatch('open-modal', id: 'export-documents');
    }

    /** "Mese scorso", "Anno <this year>", "Anno <last year>". */
    public function exportPresets(): array
    {
        $year = now()->year;
        $lastMonth = now()->subMonthNoOverflow();

        return [
            'last_month' => ['Mese scorso', $lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()],
            'year' => ["Anno {$year}", Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear()],
            'last_year' => ['Anno '.($year - 1), Carbon::create($year - 1)->startOfYear(), Carbon::create($year - 1)->endOfYear()],
        ];
    }

    public function setExportPeriod(string $preset): void
    {
        if ($period = $this->exportPresets()[$preset] ?? null) {
            $this->exportStart = $period[1]->toDateString();
            $this->exportEnd = $period[2]->toDateString();
        }
    }

    /** The preset of the chosen dates, if any (its button is highlighted). */
    public function exportPreset(): ?string
    {
        foreach ($this->exportPresets() as $key => [, $start, $end]) {
            if ($this->exportStart === $start->toDateString() && $this->exportEnd === $end->toDateString()) {
                return $key;
            }
        }

        return null;
    }

    /** The formats of the documents: [format => available]. XML of the fatture attive: still to come. */
    public function exportFormats(): array
    {
        return $this->exportDocuments === 'active'
            ? ['pdf' => true, 'csv' => true, 'xml' => false]
            : ['pdf' => true, 'xml' => true];
    }

    public function updatedExportDocuments(): void
    {
        if (! in_array($this->exportFormat, array_keys(array_filter($this->exportFormats())), true)) {
            $this->exportFormat = 'pdf';
        }
    }

    public function requestExport(): void
    {
        abort_unless(auth()->user()->canAccessAccounting(), 403);

        $this->validate([
            'exportDocuments' => ['required', 'in:'.implode(',', array_keys(AccountingExport::DOCUMENTS))],
            'exportFormat' => ['required', 'in:'.implode(',', array_keys(array_filter($this->exportFormats())))],
            'exportStart' => ['required', 'date'],
            'exportEnd' => ['required', 'date', 'after_or_equal:exportStart'],
        ], [
            'exportEnd.after_or_equal' => 'La data fine deve essere uguale o successiva alla data inizio.',
            'exportFormat.in' => 'Scegli un formato disponibile.',
        ], [
            'exportStart' => 'data inizio',
            'exportEnd' => 'data fine',
        ]);

        $export = AccountingExport::create([
            'user_id' => auth()->id(),
            'documents' => $this->exportDocuments,
            'format' => $this->exportFormat,
            'starts_on' => $this->exportStart,
            'ends_on' => $this->exportEnd,
        ]);

        AccessLog::record('accounting_export_requested', null, ['export' => $export->id, 'documents' => $export->documents, 'format' => $export->format]);
        BuildAccountingExport::dispatchAfterResponse($export->id);

        unset($this->exports);
        $this->exportTab = 'requests';

        Notification::make()->title('Richiesta inviata')->body('Il file sarà pronto tra poco in "Le mie richieste".')->success()->send();
    }

    /** The requests of the user still kept, newest first. */
    #[Computed]
    public function exports(): Collection
    {
        return AccountingExport::query()
            ->where('user_id', auth()->id())
            ->where('created_at', '>=', now()->subDays(AccountingExport::DAYS))
            ->latest()->latest('id')->limit(30)->get();
    }

    public function exportsPending(): bool
    {
        return $this->exports->contains('status', 'pending');
    }
}
