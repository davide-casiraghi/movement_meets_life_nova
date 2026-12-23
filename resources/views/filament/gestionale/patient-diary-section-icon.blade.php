{{-- The icon of a section of a treatment (TreatmentNote::FIELDS). "history" (Prossima seduta): a clock
     with a circular arrow, not among the heroicons (drawn as the "history" icon of Lucide, ISC license). --}}
@if ($icon === 'history')
    <svg class="gest-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
@else
    <x-filament::icon :icon="$icon" class="gest-icon" />
@endif
