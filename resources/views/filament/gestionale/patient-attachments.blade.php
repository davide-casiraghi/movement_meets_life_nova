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
        @if (count($this->attachmentUploads))
            {{-- The files chosen: their names can be changed, then "Carica" stores them. --}}
            <section class="gest-pat-staged" wire:key="attachments-staged">
                <header class="gest-pat-staged-head">
                    <div>
                        <h3>{{ count($this->attachmentUploads) }} file selezionati</h3>
                        <p>Per modificare il nome dell'allegato, clicca sul nome del file.</p>
                    </div>
                    <div class="gest-pat-staged-buttons">
                        <button type="button" class="gest-pat-cancel" wire:click="cancelAttachmentUploads">Annulla</button>
                        <button type="button" class="gest-pat-save" wire:click="saveAttachmentUploads" wire:loading.attr="disabled" wire:target="saveAttachmentUploads">
                            <x-filament::icon icon="heroicon-s-cloud-arrow-up" class="gest-icon" />
                            <span wire:loading.remove wire:target="saveAttachmentUploads">Carica</span>
                            <span wire:loading wire:target="saveAttachmentUploads">Caricamento…</span>
                        </button>
                    </div>
                </header>
                <ul class="gest-pat-staged-list">
                    @foreach ($this->attachmentUploads as $i => $file)
                        @php($isPdf = strtolower($file->getClientOriginalExtension()) === 'pdf')
                        <li class="gest-pat-staged-item" wire:key="staged-{{ $i }}-{{ $file->getFilename() }}">
                            <span class="gest-pat-staged-icon" aria-hidden="true">
                                @if ($isPdf)
                                    @include('filament.gestionale.pdf-icon')
                                @else
                                    <x-filament::icon icon="heroicon-s-photo" class="gest-pat-staged-svg" />
                                @endif
                            </span>
                            <div class="gest-pat-staged-text">
                                <input type="text" class="gest-pat-staged-name" wire:model="attachmentNames.{{ $i }}" maxlength="{{ \App\Models\PatientAttachment::NAME_MAX }}" aria-label="Nome dell'allegato">
                                <small>{{ $this::attachmentSize($file->getSize()) }}</small>
                                @error("attachmentNames.$i")
                                    <p class="gest-pat-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="button" class="gest-pat-staged-remove" wire:click="removeAttachmentUpload({{ $i }})" title="Togli" aria-label="Togli {{ $this->attachmentNames[$i] ?? '' }}">
                                <x-filament::icon icon="heroicon-s-trash" class="gest-icon" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @else
            {{-- The whole box is the button: the files chosen are shown above before "Carica". --}}
            <label class="gest-pat-drop" wire:loading.class="gest-pat-drop-busy" wire:target="attachmentUploads">
                <input type="file" multiple class="gest-pat-input" wire:model="attachmentUploads" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf">
                <x-filament::icon icon="heroicon-s-cloud-arrow-up" class="gest-pat-cloud" />
                <span class="gest-pat-cta" wire:loading.remove wire:target="attachmentUploads">Clicca per caricare un allegato</span>
                <span class="gest-pat-cta" wire:loading wire:target="attachmentUploads">Caricamento in corso…</span>
                <span class="gest-pat-hint">PNG, JPG, PDF fino a 5MB</span>
            </label>
        @endif
        @error('attachmentUploads')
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
