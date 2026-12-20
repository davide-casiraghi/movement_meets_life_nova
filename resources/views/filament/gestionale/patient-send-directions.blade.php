{{-- "Invia info per raggiungermi" (Generali > Contatti, right of "Preferenza di contatto"): by email or
     WhatsApp as the preference chosen in the form says (SendsStudioDirections). --}}
@php($patient = $this->getRecord())
@php($page = \App\Filament\Resources\Patients\Pages\ViewPatient::class)
<div class="gest-send-directions"
    x-data="{
        sending: false,
        channels: @js(collect(\App\Enums\ContactPreference::cases())->mapWithKeys(fn ($case) => [$case->value => $page::directionsChannel($patient, $case->value)])->put('', $page::directionsChannel($patient, null))),
        get channel() { return this.channels[$wire.get('data.contact_preference') ?? ''] ?? this.channels['']; },
        async send() {
            if (this.sending) { return; }
            this.sending = true;
            const channel = this.channel;
            // WhatsApp: the tab is opened now (a tab opened after the answer would be blocked).
            const tab = channel === 'whatsapp' ? window.open('', '_blank') : null;
            const url = await $wire.sendStudioDirections(channel);
            this.sending = false;
            if (tab) { url ? (tab.location.href = url) : tab.close(); }
        },
    }">
    <x-filament::button color="primary" icon="heroicon-o-map-pin" x-on:click="send()" x-bind:disabled="sending"
        x-bind:title="channel === 'whatsapp' ? 'Apre WhatsApp con il messaggio pronto' : 'Invia per email'">
        Invia info per raggiungermi
    </x-filament::button>
    <span class="gest-send-directions-via" x-text="channel === 'whatsapp' ? 'via WhatsApp' : 'via email'"></span>
</div>
