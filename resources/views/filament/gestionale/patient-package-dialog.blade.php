{{-- "Nuovo pacchetto": first the search in the price list, then the form. --}}
@php($patientName = $this->getRecord()->full_name)
<div class="gest-pa-dialog-backdrop" x-data x-on:keydown.escape.window="$wire.closePackage()">
    <div class="gest-pkd" role="dialog" aria-modal="true" aria-labelledby="gest-pkd-title">
        @if ($this->packageStep === 'search')
            <header class="gest-pkd-head">
                <h2 id="gest-pkd-title">Nuovo pacchetto · {{ $patientName }}</h2>
                <button type="button" class="gest-pk-icon-btn" wire:click="closePackage" aria-label="Chiudi"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
            </header>
            <div class="gest-pkd-body">
                <input type="text" class="gest-pkd-input" wire:model.live.debounce.250ms="packageSearch" placeholder="Cerca nel listino, oppure scrivi un nome nuovo" aria-label="Cerca nel listino" x-init="$nextTick(() => $el.focus())" wire:keydown.enter="startPackage(null, true)">
                <div class="gest-pkd-results">
                    @if (filled(trim($this->packageSearch)))
                        @foreach ($this->packageServices() as $service)
                            <button type="button" wire:click="startPackage({{ $service->id }})">
                                <span>{{ $service->name }}</span>
                                <small>{{ number_format((float) $service->price, 2, ',', '.') }} € a seduta</small>
                            </button>
                        @endforeach
                        <button type="button" class="gest-pkd-new" wire:click="startPackage(null, true)">+ Crea «{{ trim($this->packageSearch) }}»</button>
                    @else
                        <button type="button" class="gest-pkd-new" wire:click="startPackage">+ Crea da zero</button>
                    @endif
                </div>
            </div>
            <footer class="gest-pkd-foot">
                <span></span>
                <button type="button" class="gest-pkd-cancel" wire:click="closePackage">Annulla</button>
            </footer>
        @else
            @php($draft = $this->packageDraft())
            @php($services = $this->packageServiceOptions())
            <header class="gest-pkd-head">
                <h2 id="gest-pkd-title">Nuovo pacchetto · {{ $patientName }}</h2>
                <button type="button" class="gest-pkd-back" wire:click="packageBack"><x-filament::icon icon="heroicon-m-arrow-left" class="gest-icon-xs" /> Indietro</button>
            </header>
            <div class="gest-pkd-body">
                <label class="gest-pkd-label" for="gest-pkd-name">Nome</label>
                <input id="gest-pkd-name" type="text" maxlength="150" @class(['gest-pkd-input', 'gest-pkd-invalid' => $draft['missing'] === 'Manca il nome']) wire:model.live.debounce.250ms="packageForm.name" x-init="$nextTick(() => $el.focus())">
                @error('name') <p class="gest-pkd-error">{{ $message }}</p> @enderror

                <div class="gest-pkd-grid gest-pkd-grid-head">
                    <span>Trattamento</span><span>Sedute</span><span>Prezzo a seduta</span><span class="gest-num">Totale riga</span><span></span>
                </div>
                @foreach ($this->packageForm['items'] as $index => $row)
                    @php($service = $services->firstWhere('id', (int) ($row['service_id'] ?? 0)))
                    <div class="gest-pkd-grid" wire:key="pkd-row-{{ $index }}">
                        <select wire:model.live="packageForm.items.{{ $index }}.service_id" aria-label="Trattamento">
                            <option value="">Scegli il trattamento...</option>
                            @foreach ($services as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" min="1" max="200" step="1" inputmode="numeric" wire:model.live.debounce.250ms="packageForm.items.{{ $index }}.sessions" aria-label="Sedute">
                        <span class="gest-pkd-price">
                            <span class="gest-pkd-money"><input type="text" inputmode="decimal" wire:model.live.debounce.250ms="packageForm.items.{{ $index }}.price" aria-label="Prezzo a seduta"><i>€</i></span>
                            @if ($service)
                                <small>listino {{ number_format((float) $service->price, 2, ',', '.') }} €</small>
                            @endif
                        </span>
                        <strong class="gest-num">{{ $draft['rows'][$index] !== null ? number_format($draft['rows'][$index], 2, ',', '.').' €' : '—' }}</strong>
                        @if (count($this->packageForm['items']) > 1)
                            <button type="button" class="gest-pk-icon-btn" wire:click="removePackageItem({{ $index }})" aria-label="Togli il trattamento"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                        @else
                            <span></span>
                        @endif
                    </div>
                @endforeach
                @error('items.*') <p class="gest-pkd-error">{{ $message }}</p> @enderror
                <button type="button" class="gest-pkd-add" wire:click="addPackageItem">+ Trattamento</button>
            </div>
            <footer class="gest-pkd-foot">
                <strong>{{ $draft['sessions'] }} {{ $draft['sessions'] === 1 ? 'seduta' : 'sedute' }} · {{ number_format($draft['total'], 2, ',', '.') }} €</strong>
                <span class="gest-pkd-actions">
                    @if ($draft['missing'])
                        <span class="gest-pkd-missing">{{ $draft['missing'] }}</span>
                    @endif
                    <button type="button" class="gest-pkd-cancel" wire:click="closePackage">Annulla</button>
                    <x-filament::button wire:click="createPackage" :disabled="(bool) $draft['missing']">Crea pacchetto</x-filament::button>
                </span>
            </footer>
        @endif
    </div>
</div>
