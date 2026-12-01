{{-- An appointment in the "Appuntamenti" tab of the patient page. --}}
@php($start = $appointment->starts_at->setTimezone($timezone)->locale('it'))
<div class="gest-pa-row" wire:key="pa-{{ $appointment->id }}">
    <div class="gest-pa-when">
        <span class="gest-pa-day">{{ ucfirst($start->translatedFormat('D j M Y')) }}</span>
        <span>{{ $start->format('H:i') }} - {{ $appointment->ends_at->setTimezone($timezone)->format('H:i') }}</span>
    </div>
    <div class="gest-pa-what">
        <span class="gest-pa-title">{{ $appointment->title }}</span>
        @if ($appointment->packageItem)
            <span class="gest-pa-badge">{{ $appointment->packageItem->package->name }}</span>
        @endif
        @if ($appointment->status !== \App\Enums\AppointmentStatus::Scheduled)
            <span class="gest-pa-status">{{ $appointment->status->getLabel() }}</span>
        @endif
    </div>
    <div class="gest-pa-money">
        @if ((float) $appointment->price > 0)
            @if ($past)
                <label class="gest-pa-paid">
                    Pagato
                    <select wire:change="setAppointmentPaid({{ $appointment->id }}, $event.target.value === '1')">
                        <option value="0" @selected(! $appointment->paid)>No</option>
                        <option value="1" @selected($appointment->paid)>Sì</option>
                    </select>
                </label>
            @endif
            <span>Prezzo <strong>{{ number_format((float) $appointment->price, 2, ',', '.') }} €</strong></span>
        @endif
    </div>
</div>
