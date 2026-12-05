{{-- Empty "Fatture Passive" list (the same illustration as "Spese"). --}}
<div class="gest-empty-expenses">
    <h3>Non abbiamo trovato nessuna fattura passiva</h3>
    <svg viewBox="0 0 240 200" class="gest-empty-illustration" aria-hidden="true">
        <ellipse cx="120" cy="110" rx="105" ry="80" fill="#eef2ff" />
        <path d="M72 38h82l14 14v112l-11-7-11 7-11-7-11 7-11-7-11 7-11-7-11 7z" fill="#fff" stroke="#c7d2fe" stroke-width="3" stroke-linejoin="round" />
        <rect x="86" y="62" width="58" height="7" rx="3.5" fill="#c7d2fe" />
        <rect x="86" y="80" width="44" height="7" rx="3.5" fill="#e0e7ff" />
        <rect x="86" y="98" width="52" height="7" rx="3.5" fill="#e0e7ff" />
        <rect x="86" y="122" width="30" height="9" rx="4.5" fill="#a5b4fc" />
        <circle cx="160" cy="118" r="28" fill="#ffffffcc" stroke="#4f46e5" stroke-width="8" />
        <path d="M180 138l26 26" stroke="#4f46e5" stroke-width="12" stroke-linecap="round" />
        <path d="M150 108a14 14 0 0 1 14-6" stroke="#a5b4fc" stroke-width="4" stroke-linecap="round" fill="none" />
    </svg>
    <p>Carica il PDF della prima fattura di un fornitore</p>
    <x-filament::button wire:click="mountAction('createSupplierInvoice')">Carica fattura passiva</x-filament::button>
</div>
