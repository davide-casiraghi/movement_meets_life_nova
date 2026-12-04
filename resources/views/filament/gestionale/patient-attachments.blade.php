{{-- Scheda paziente > Allegati (App\Filament\Resources\Patients\Pages\Concerns\ManagesAttachmentsTab). --}}
@php
    $attachments = $this->patientAttachments();
    $canUpload = auth()->user()->can('create', \App\Models\PatientAttachment::class);
    $timezone = config('gestionale.timezone');
@endphp

<div class="gest-pat">
    <header class="gest-pat-head">
        <h2>Allegati</h2>
        <p>Carica e gestisci gli allegati dei tuoi pazienti</p>
    </header>

    @if ($canUpload)
        {{-- The whole box is the button; the file is stored as soon as it is uploaded. --}}
        <label class="gest-pat-drop" wire:loading.class="gest-pat-drop-busy" wire:target="attachmentUpload">
            <input type="file" class="gest-pat-input" wire:model="attachmentUpload" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf">
            <x-filament::icon icon="heroicon-s-cloud-arrow-up" class="gest-pat-cloud" />
            <span class="gest-pat-cta" wire:loading.remove wire:target="attachmentUpload">Clicca per caricare un allegato</span>
            <span class="gest-pat-cta" wire:loading wire:target="attachmentUpload">Caricamento in corso…</span>
            <span class="gest-pat-hint">PNG, JPG, PDF fino a 5MB</span>
        </label>
        @error('attachmentUpload')
            <p class="gest-pat-error" role="alert">{{ $message }}</p>
        @enderror
    @endif

    @if ($attachments->isNotEmpty())
        <ul class="gest-pat-list">
            @foreach ($attachments as $attachment)
                <li class="gest-pat-item" wire:key="attachment-{{ $attachment->id }}" x-data="{ menu: false }">
                    <span @class(['gest-pat-icon', 'gest-pat-icon-pdf' => ! $attachment->isImage()])>
                        <x-filament::icon :icon="$attachment->isImage() ? 'heroicon-o-photo' : 'heroicon-o-document-text'" class="gest-icon" />
                    </span>
                    <button type="button" class="gest-pat-name" wire:click="downloadAttachment({{ $attachment->id }})" title="Scarica">
                        <strong>{{ $attachment->original_name }}</strong>
                        <small>
                            {{ $this::attachmentSize($attachment) }} ·
                            {{ $attachment->created_at->setTimezone($timezone)->format('d/m/Y, H:i') }} ·
                            {{ $attachment->created_by === auth()->id() ? 'Caricato da te' : 'Caricato da '.($attachment->author?->getFilamentName() ?? 'utente eliminato') }}
                        </small>
                    </button>
                    {{-- Three dots: "Scarica" and "Cancella allegato" (asks for confirmation). --}}
                    <div class="gest-ev-sheet-more" x-on:click.outside="menu = false">
                        <button type="button" class="gest-ev-sheet-more-btn" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-label="Altre azioni">
                            <x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" />
                        </button>
                        <div class="gest-ev-sheet-menu" x-show="menu" x-cloak>
                            <button type="button" wire:click="downloadAttachment({{ $attachment->id }})" x-on:click="menu = false">
                                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="gest-icon-sm" /> Scarica
                            </button>
                            @can('delete', $attachment)
                                <button type="button" class="gest-ev-menu-danger"
                                        wire:click="deleteAttachment({{ $attachment->id }})"
                                        wire:confirm="Cancellare l'allegato «{{ $attachment->original_name }}»? Non si può annullare."
                                        x-on:click="menu = false">
                                    <x-filament::icon icon="heroicon-o-trash" class="gest-icon-sm" /> Cancella allegato
                                </button>
                            @endcan
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @elseif (! $canUpload)
        <p class="gest-pat-none">Nessun allegato.</p>
    @endif
</div>
