{{-- Empty "Proforma" list. The illustration is a plain inline SVG (binoculars looking at charts). --}}
<div class="gest-empty-expenses">
    <h3>Non abbiamo trovato nessun documento</h3>
    <svg viewBox="0 0 240 200" class="gest-empty-illustration" aria-hidden="true">
        <ellipse cx="120" cy="112" rx="105" ry="80" fill="#e0f7fb" />
        <path d="M58 182c6-38 30-58 62-58s56 20 62 58z" fill="#67d4e8" />
        <path d="M86 74c0-26 16-42 36-42 22 0 34 16 34 38l-4 18H90z" fill="#3b3b5c" />
        <rect x="70" y="80" width="44" height="40" rx="18" fill="#3b3b5c" />
        <rect x="126" y="80" width="44" height="40" rx="18" fill="#3b3b5c" />
        <rect x="110" y="92" width="20" height="14" rx="4" fill="#3b3b5c" />
        <circle cx="92" cy="100" r="17" fill="#fff" stroke="#67d4e8" stroke-width="4" />
        <circle cx="148" cy="100" r="17" fill="#fff" stroke="#67d4e8" stroke-width="4" />
        <rect x="84" y="100" width="4" height="9" rx="1" fill="#4f9bd9" />
        <rect x="90" y="94" width="4" height="15" rx="1" fill="#4f9bd9" />
        <rect x="96" y="97" width="4" height="12" rx="1" fill="#4f9bd9" />
        <path d="M148 100V86a14 14 0 0 1 14 14z" fill="#67d4e8" />
        <path d="M148 100h14a14 14 0 1 1-14-14z" fill="#c7eef6" />
        <path d="M74 118c-4 10-2 22 8 26M166 118c4 10 2 22-8 26" stroke="#f4c7d0" stroke-width="10" stroke-linecap="round" fill="none" />
    </svg>
    <p>Crea il tuo primo proforma 😊</p>
    <x-filament::button tag="a" :href="\App\Filament\Resources\Invoices\InvoiceResource::getUrl('create-proforma')">Crea nuovo documento</x-filament::button>
</div>
