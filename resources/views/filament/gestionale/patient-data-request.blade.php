{{-- "Chiedi dati al paziente" (Generali): channel, then the message to change; the link is added when sending.
     Opened by the button next to "Aggiorna dati paziente" (event gest-patient-data-request). --}}
@php($patient = $this->getRecord())
@php($sender = \App\Services\Gestionale\PatientDataRequests::class)
<div x-data="{
        open: false, channel: null, message: '', subject: '', loading: false, sending: false,
        max: {{ $sender::MESSAGE_MAX }},
        async choose(channel) {
            if (this.loading) { return; }
            this.loading = true;
            const proposed = await $wire.patientDataMessage();
            this.loading = false;
            this.message = proposed.message;
            this.subject = proposed.subject;
            this.channel = channel;
            this.$nextTick(() => this.$refs.message.focus());
        },
        get ready() { return this.message.trim() !== '' && this.message.length <= this.max && (this.channel !== 'email' || this.subject.trim() !== ''); },
        async send() {
            if (this.sending || ! this.ready) { return; }
            this.sending = true;
            // WhatsApp: the tab is opened now (a tab opened after the answer would be blocked).
            const tab = this.channel === 'whatsapp' ? window.open('', '_blank') : null;
            const url = await $wire.sendPatientDataRequest(this.channel, this.message, this.channel === 'email' ? this.subject : null);
            this.sending = false;
            if (tab) { url ? (tab.location.href = url) : tab.close(); }
            if (url !== null) { this.open = false; }
        },
    }"
    x-on:gest-patient-data-request.window="open = true; channel = null">
    <div class="gest-pa-dialog-backdrop" x-show="open" x-cloak>
        <div class="gest-dy-confirm gest-dy-send" role="dialog" aria-modal="true" aria-labelledby="gest-pd-title" x-on:click.outside="if (! sending && ! loading) open = false">
            <h2 id="gest-pd-title" x-text="channel ? 'Anteprima del messaggio' : 'Chiedi i dati per la fattura'"></h2>

            {{-- Step 1: the channel. --}}
            <template x-if="! channel">
                <div>
                    <p>Come vuoi inviare a {{ $patient->first_name }} il link per completare codice fiscale, data e luogo di nascita{{ blank($patient->email) ? ', indirizzo ed email' : ' e indirizzo' }}?</p>
                    <div class="gest-dy-send-options">
                        <button type="button" x-on:click="choose('email')" x-bind:disabled="loading" @disabled(blank($patient->email))>
                            <x-filament::icon icon="heroicon-o-envelope" class="gest-icon" />
                            <span><strong>Email</strong><small>{{ filled($patient->email) ? 'A '.$patient->email : 'Il paziente non ha un indirizzo email' }}</small></span>
                        </button>
                        <button type="button" x-on:click="choose('whatsapp')" x-bind:disabled="loading" @disabled($patient->whatsappNumber() === null)>
                            <img src="{{ asset('images/gestionale/whatsapp.png') }}" alt="" width="20" height="20">
                            <span><strong>WhatsApp</strong><small>{{ $patient->whatsappNumber() !== null ? 'Al '.$patient->mobile : 'Il paziente non ha un cellulare valido' }}</small></span>
                        </button>
                    </div>
                    <p class="gest-dy-send-loading" x-show="loading" x-cloak><x-filament::loading-indicator class="gest-icon-sm" /> Preparo il messaggio…</p>
                </div>
            </template>

            {{-- Step 2: the message, editable; the link is added when sending. --}}
            <div class="gest-dy-send-message" x-show="channel" x-cloak>
                <p x-text="channel === 'email' ? {{ \Illuminate\Support\Js::from('Per email a '.$patient->email.'. Sotto il messaggio c’è il pulsante «Completa i tuoi dati».') }} : {{ \Illuminate\Support\Js::from('Su WhatsApp al '.$patient->mobile.': il messaggio lo invii tu dalla chat. In fondo viene aggiunto il link al modulo.') }}"></p>
                <template x-if="channel === 'email'">
                    <label class="gest-dy-send-field">Oggetto
                        <input type="text" x-model="subject" maxlength="{{ $sender::SUBJECT_MAX }}">
                    </label>
                </template>
                <label class="gest-dy-send-field">Messaggio
                    <textarea x-ref="message" rows="9" x-model="message"></textarea>
                </label>
                <small class="gest-dy-send-count" x-bind:class="message.length > max && 'gest-dy-send-over'" x-text="message.length + ' / ' + max"></small>
                <small class="gest-dy-send-count">Il link vale {{ \App\Models\PatientDataRequest::DAYS }} giorni e si usa una volta sola. Quello che il paziente inserisce va direttamente nella scheda.</small>
            </div>

            <div class="gest-dy-confirm-buttons">
                <button type="button" class="gest-dy-confirm-cancel" x-show="! channel" x-on:click="open = false" x-bind:disabled="loading">Annulla</button>
                <button type="button" class="gest-dy-confirm-cancel" x-show="channel" x-cloak x-on:click="channel = null" x-bind:disabled="sending">Indietro</button>
                <button type="button" class="gest-dy-send-btn" x-show="channel" x-cloak x-bind:class="channel === 'whatsapp' && 'gest-dy-send-btn-whatsapp'" x-on:click="send()" x-bind:disabled="sending || ! ready">
                    <x-filament::loading-indicator class="gest-icon-sm" x-show="sending" x-cloak />
                    <span x-text="sending ? 'Invio in corso…' : (channel === 'email' ? 'Invia' : 'Apri WhatsApp e invia')"></span>
                </button>
            </div>
        </div>
    </div>
</div>
