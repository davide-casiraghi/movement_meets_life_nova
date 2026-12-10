{{-- Impostazioni: App\Filament\Pages\Impostazioni. --}}
<x-filament-panels::page>
    <div class="gest-settings" x-data="{ part: $wire.entangle('part') }">
        <nav class="gest-settings-tabs" role="tablist">
            @foreach (\App\Filament\Pages\Impostazioni::tabs() as $key => [$label, $icon])
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')" @class(['gest-settings-tab', 'gest-settings-tab-active' => $tab === $key])>
                    <x-filament::icon :icon="$icon" class="gest-icon" /> {{ $label }}
                </button>
            @endforeach
        </nav>

        @if ($tab === 'studio')
            <form wire:submit="saveStudio" class="gest-settings-body" novalidate>
                <div class="gest-settings-bar">
                    <div class="gest-settings-parts">
                        <button type="button" x-on:click="part = 'general'" x-bind:class="part === 'general' ? 'gest-settings-part-active' : ''" class="gest-settings-part">Generali</button>
                        <button type="button" x-on:click="part = 'fiscal'" x-bind:class="part === 'fiscal' ? 'gest-settings-part-active' : ''" class="gest-settings-part">Fiscalità</button>
                    </div>
                    <div class="gest-settings-save">
                        <button type="submit" class="gest-settings-save-btn" wire:loading.attr="disabled" wire:target="saveStudio">Salva dati</button>
                        @if ($studioInvalid)
                            <div class="gest-settings-invalid">Form non valido. Ricontrolla le informazioni</div>
                        @endif
                    </div>
                </div>

                {{ $this->studioForm }}

                <div class="gest-settings-save gest-settings-save-bottom">
                    <button type="submit" class="gest-settings-save-btn gest-settings-save-btn-wide" wire:loading.attr="disabled" wire:target="saveStudio">Salva dati</button>
                </div>
            </form>
        @elseif ($tab === 'team')
            @include('filament.gestionale.settings-team')
        @elseif ($tab === 'accessi')
            {{-- Read only: who did what on which data, never changed or deleted. --}}
            <div class="gest-settings-body gest-access-log">
                {{ $this->table }}
            </div>
        @else
            <div class="gest-settings-body">
                <section class="gest-settings-card gest-settings-logo">
                    <div>
                        <h2 class="gest-settings-card-title">Logo studio</h2>
                        <p class="gest-settings-card-text">Il logo verrà utilizzato sulle fatture e sulla cartella paziente.</p>
                    </div>
                    <div>
                        <label class="gest-settings-drop" x-data="{ over: false }" x-on:dragover.prevent="over = true" x-on:dragleave="over = false" x-on:drop="over = false" x-bind:class="over && 'gest-settings-drop-over'">
                            <input type="file" accept="image/png,image/jpeg" wire:model="logo" class="gest-settings-drop-input">
                            @if ($preview = $this->getLogoPreview())
                                <img src="{{ $preview }}" alt="Logo dello studio" class="gest-settings-logo-img">
                                <span class="gest-settings-drop-link">Cambia logo</span>
                            @else
                                <x-filament::icon icon="heroicon-o-photo" class="gest-settings-drop-icon" />
                                <span class="gest-settings-drop-link">Scegli un file</span>
                            @endif
                            <span class="gest-settings-drop-hint">PNG, JPG fino a 5MB</span>
                            <span class="gest-settings-drop-hint">Dimensioni consigliate w:440px h:150px</span>
                            <span wire:loading wire:target="logo" class="gest-settings-drop-hint">Caricamento…</span>
                        </label>
                        @error('logo')<div class="gest-settings-invalid">{{ $message }}</div>@enderror
                        @if ($this->getLogoPreview())
                            <button type="button" class="gest-settings-remove" wire:click="removeLogo">Rimuovi logo</button>
                        @endif
                    </div>
                </section>

                <section class="gest-settings-card">
                    <h2 class="gest-settings-card-title gest-settings-card-title-lg">Personalizza fattura</h2>
                    <div class="gest-settings-invoice">
                        <form wire:submit="saveCustom" class="gest-settings-invoice-form" novalidate>
                            {{ $this->customForm }}
                            <div class="gest-settings-save">
                                <x-filament::button type="submit" wire:target="saveCustom">Salva</x-filament::button>
                            </div>
                        </form>
                        @include('filament.gestionale.settings-invoice-preview')
                    </div>
                </section>

                <section class="gest-settings-card">
                    <h2 class="gest-settings-card-title gest-settings-card-title-lg">Generali</h2>
                    <label class="gest-setting-line">
                        <span>Nascondere il riepilogo del fatturato nella sezione contabilità</span>
                        <input type="checkbox" role="switch" class="gest-switch" @checked(\App\Support\Gestionale\Studio::hideRevenueSummary()) x-on:change="$wire.setHideRevenueSummary($event.target.checked)">
                    </label>
                </section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
