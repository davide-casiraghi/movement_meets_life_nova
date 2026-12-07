{{-- Scheda paziente > Consensi (App\Filament\Resources\Patients\Pages\ViewPatient). --}}
@php
    $cards = $this->consentCards();
    $missing = $this->missingRequiredConsents();
@endphp

<div class="gest-pc">
    @if ($missing->isNotEmpty())
        <div class="gest-pc-alert" role="alert">
            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="gest-pc-alert-icon" />
            <div>
                <div class="gest-pc-alert-title">Consensi obbligatori mancanti</div>
                <div>Raccogliere i consensi prima di procedere con il trattamento: <strong>{{ $missing->join(', ') }}</strong>.</div>
            </div>
        </div>
    @endif

    <div class="gest-pc-head">
        <h2>Consensi</h2>
        <x-filament::dropdown placement="bottom-end">
            <x-slot name="trigger">
                <button type="button" class="gest-pc-menu" aria-label="Altre azioni">
                    <x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" />
                </button>
            </x-slot>
            <x-filament::dropdown.list>
                <x-filament::dropdown.list.item tag="a" :href="\App\Filament\Pages\ImpostazioniConsensi::getUrl()" icon="heroicon-o-cog-6-tooth">
                    Impostazioni consensi
                </x-filament::dropdown.list.item>
            </x-filament::dropdown.list>
        </x-filament::dropdown>
    </div>

    @if ($cards->isEmpty())
        <div class="gest-pc-none">Nessun tipo di consenso attivo. Aggiungilo da Modulistica › Impostazioni consensi.</div>
    @else
        <div class="gest-pc-grid">
            @foreach ($cards as ['type' => $type, 'consent' => $consent])
                @php
                    $granted = (bool) $consent?->isGranted();
                    $state = $granted ? 'granted' : ($type->is_required ? 'missing' : 'optional');
                @endphp
                <div @class(['gest-pc-card', "gest-pc-card-{$state}"]) wire:key="consent-{{ $type->id }}">
                    <div class="gest-pc-card-top">
                        <button type="button" class="gest-pc-name" wire:click="mountAction('consentDetails', { type: {{ $type->id }} })" x-tooltip="{ content: @js($type->description ?: 'Dettagli'), theme: $store.theme }">
                            <x-filament::icon icon="heroicon-s-information-circle" class="gest-pc-info" />
                            {{ $type->name }}
                        </button>
                        <input type="checkbox" class="gest-pc-check" @checked($granted)
                            aria-label="{{ $type->name }}"
                            x-tooltip="{ content: @js($granted ? 'Consenso concesso. Clicca per revocare.' : 'Consenso non concesso. Clicca per concedere.'), theme: $store.theme }"
                            x-on:click.prevent="$wire.mountAction(@js($granted ? 'revokeConsent' : 'grantConsent'), { type: {{ $type->id }} })" />
                    </div>
                    <div class="gest-pc-badges">
                        @if ($type->is_required)
                            <span class="gest-pc-badge gest-pc-badge-required">Obbligatorio</span>
                        @else
                            <span class="gest-pc-badge">Opzionale</span>
                        @endif
                        <span @class(['gest-pc-badge', 'gest-pc-badge-granted' => $granted])>Concesso</span>
                        @if ($consent?->isRevoked())
                            <span class="gest-pc-badge gest-pc-badge-revoked">Revocato</span>
                        @endif
                    </div>
                    <div class="gest-pc-dates">
                        Concesso: {{ $consent?->granted_at?->timezone(config('gestionale.timezone'))->format('d/m/y') ?? '-' }}
                        | Scadenza: {{ $consent?->expires_on?->format('d/m/y') ?? '-' }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @php($pending = $this->pendingSignatureRequests())
    @if ($pending->isNotEmpty())
        <div class="gest-pc-signed gest-pc-pending">
            <div class="gest-pc-signed-head"><h3>In attesa di firma</h3></div>
            <ul class="gest-pc-signed-list">
                @foreach ($pending as $request)
                    <li class="gest-pc-signed-row" wire:key="pending-{{ $request->id }}">
                        <x-filament::icon icon="heroicon-o-clock" class="gest-pc-signed-icon gest-pc-pending-icon" />
                        <div class="gest-pc-signed-text">
                            <div class="gest-pc-signed-name">{{ $request->title() }}</div>
                            <div class="gest-pc-signed-meta">
                                Inviato via {{ \App\Models\SignatureRequest::CHANNELS[$request->channel] ?? $request->channel }} a {{ $request->recipient }} il {{ $this->signedOn($request->created_at) }}
                                · il link scade il {{ $this->signedOn($request->expires_at) }}
                                @if ($request->verified_at) · aperto @endif
                            </div>
                        </div>
                        <button type="button" class="gest-pc-signed-cancel" wire:click="cancelSignatureRequest({{ $request->id }})" wire:confirm="Annullare la richiesta di firma? Il link smetterà di funzionare.">Annulla</button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @php($signed = $this->signedDocuments())
    @if ($signed->isNotEmpty())
        <div class="gest-pc-signed">
            <div class="gest-pc-signed-head">
                <h3>Documenti firmati <button type="button" class="gest-pc-sign-info" wire:click="mountAction('signatureInfo')" aria-label="Informazioni sulla firma elettronica" x-tooltip="{ content: 'Informazioni sulla firma elettronica', theme: $store.theme }"><x-filament::icon icon="heroicon-s-information-circle" class="gest-icon" /></button></h3>
                <div class="gest-pc-signed-buttons">
                    <x-filament::button size="sm" color="gray" icon="heroicon-m-paper-airplane" wire:click="mountAction('sendForSignature')">Invia da firmare</x-filament::button>
                    <x-filament::button size="sm" icon="heroicon-m-pencil-square" wire:click="mountAction('signDocument')">Firma un documento</x-filament::button>
                </div>
            </div>
            <ul class="gest-pc-signed-list">
                @foreach ($signed as $document)
                    <li class="gest-pc-signed-row" wire:key="signed-{{ $document->id }}">
                        <x-filament::icon icon="heroicon-o-document-check" class="gest-pc-signed-icon" />
                        <div class="gest-pc-signed-text">
                            <div class="gest-pc-signed-name">{{ $document->title() }}</div>
                            <div class="gest-pc-signed-meta">
                                Firmato da {{ $document->signer_name }} il {{ $this->signedOn($document->signed_at) }}
                                @if ($document->signatureRequest) · a distanza, link inviato da {{ $document->author?->getFilamentName() ?? '-' }}
                                @elseif ($document->author) · in studio, raccolta da {{ $document->author->getFilamentName() }} @endif
                            </div>
                        </div>
                        <button type="button" class="gest-pc-signed-download" wire:click="mountAction('sendSignedCopy', { document: {{ $document->id }} })">
                            <x-filament::icon icon="heroicon-m-envelope" class="gest-icon" /> Invia copia
                        </button>
                        <button type="button" class="gest-pc-signed-download" wire:click="downloadSignedDocument({{ $document->id }})">
                            <x-filament::icon icon="heroicon-m-arrow-down-tray" class="gest-icon" /> Scarica PDF
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
    <div class="gest-pc-sign">
            <h3>Firma elettronica <button type="button" class="gest-pc-sign-info" wire:click="mountAction('signatureInfo')" aria-label="Informazioni sulla firma elettronica" x-tooltip="{ content: 'Informazioni sulla firma elettronica', theme: $store.theme }"><x-filament::icon icon="heroicon-s-information-circle" class="gest-icon" /></button></h3>
            <p class="gest-pc-sign-lead">Fai firmare i documenti ai tuoi pazienti in modo semplice e veloce 😊</p>
            <p class="gest-pc-sign-sub">Evita di stampare carta inutilmente 🌳</p>
            <svg class="gest-pc-sign-art" viewBox="0 0 220 180" aria-hidden="true">
                <ellipse cx="112" cy="104" rx="96" ry="70" fill="#e0f2fe" />
                <rect x="46" y="22" width="134" height="92" rx="6" fill="#fff" stroke="#334155" stroke-width="3" />
                <rect x="58" y="34" width="110" height="68" fill="#f0f9ff" />
                <g fill="#7dd3fc">
                    <rect x="70" y="70" width="9" height="26" /><rect x="84" y="58" width="9" height="38" />
                    <rect x="98" y="64" width="9" height="32" /><rect x="112" y="48" width="9" height="48" />
                    <rect x="126" y="56" width="9" height="40" /><rect x="140" y="66" width="9" height="30" />
                </g>
                <path d="M104 114h18l6 26h-30z" fill="#94a3b8" /><rect x="88" y="138" width="50" height="6" rx="3" fill="#64748b" />
                <circle cx="44" cy="78" r="8" fill="#ea580c" /><path d="M36 90h16l4 36H32z" fill="#bae6fd" /><path d="M38 126l-2 30M50 126l2 30" stroke="#1e293b" stroke-width="4" stroke-linecap="round" />
                <path d="M52 96l18-14" stroke="#ea580c" stroke-width="3" stroke-linecap="round" />
                <circle cx="166" cy="86" r="8" fill="#1e293b" /><path d="M158 98h16l4 32h-24z" fill="#38bdf8" /><path d="M160 130l-4 26M172 130l4 26" stroke="#1e293b" stroke-width="4" stroke-linecap="round" />
                <path d="M158 104l-14 4" stroke="#1e293b" stroke-width="3" stroke-linecap="round" />
            </svg>
            <div class="gest-pc-sign-buttons">
                <x-filament::button wire:click="mountAction('signDocument')">Firma il primo documento</x-filament::button>
                <x-filament::button color="gray" icon="heroicon-m-paper-airplane" wire:click="mountAction('sendForSignature')">Invia da firmare a distanza</x-filament::button>
            </div>
        </div>
    @endif
</div>
