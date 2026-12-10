<x-filament-panels::page>
    <div class="gest-underline-tabs" role="tablist">
        <button type="button" role="tab" wire:click="$set('tab', 'reminders')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'reminders'])>
            Reminders
        </button>
        <button type="button" role="tab" wire:click="$set('tab', 'scheduled')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'scheduled'])>
            Scheduled messages
        </button>
    </div>

    <div wire:key="reminders-tab-{{ $tab }}">
        @if ($tab === 'reminders')
            @vite('resources/js/gestionale-reminders.js')

            <p class="gest-tab-description">
                I tuoi promemoria personali: scegli giorno e ora, e ti arriva una notifica per email o WhatsApp. Se non lo segni come fatto, la notifica si ripete con la frequenza che hai scelto. Solo tu vedi i tuoi reminder.
            </p>

            {{-- The personal reminders, in a calendar like the one of the Calendario. --}}
            <div class="gest-calendar gest-reminders" x-data="gestionaleReminders({ $wire, initialView: 'timeGridWeek' })">
                <div class="gest-calendar-toolbar">
                    <div class="gest-calendar-toolbar-left">
                        <button type="button" class="gest-btn-dark" x-on:click="today()">Oggi</button>
                        <button type="button" class="gest-icon-btn" x-on:click="prev()" aria-label="Periodo precedente">
                            <x-filament::icon icon="heroicon-o-chevron-left" class="gest-icon" />
                        </button>
                        <button type="button" class="gest-icon-btn" x-on:click="next()" aria-label="Periodo successivo">
                            <x-filament::icon icon="heroicon-o-chevron-right" class="gest-icon" />
                        </button>
                    </div>

                    <h2 class="gest-calendar-title" x-text="title"></h2>

                    <div class="gest-calendar-toolbar-right">
                        <label class="gest-check">
                            <input type="checkbox" x-model="showDone" x-on:change="refetch()">
                            Mostra fatti
                        </label>

                        <select class="gest-select" x-bind:value="view" x-on:change="changeView($event.target.value)" aria-label="Vista">
                            <option value="timeGridDay">Giorno</option>
                            <option value="timeGridWeek">Settimana</option>
                            <option value="dayGridMonth">Mese</option>
                            <option value="listWeek">Programma</option>
                        </select>

                        <x-filament::button icon="heroicon-o-plus" x-on:click="$wire.mountAction('createReminder')">
                            Nuovo reminder
                        </x-filament::button>
                    </div>
                </div>

                <div class="gest-calendar-main">
                    <div class="gest-calendar-body" wire:ignore>
                        <div x-ref="calendar"></div>
                    </div>
                </div>

                @include('filament.gestionale.calendar-context-menu')
            </div>
        @elseif (! $this->canScheduleMessages())
            <x-filament::empty-state
                icon="heroicon-o-paper-airplane"
                heading="Scheduled messages"
                description="Solo i fisioterapisti possono programmare messaggi ai pazienti."
            />
        @else
            {{-- Messages to the patients, sent at a set time. --}}
            <div class="gest-scheduled">
                <div class="gest-scheduled-toolbar">
                    <p>Scrivi un messaggio per un paziente e scegli quando inviarlo, per email o WhatsApp.</p>
                    {{ $this->createMessageAction }}
                </div>

                @php($messages = $this->scheduledMessages())
                @if ($messages->isEmpty())
                    <x-filament::empty-state
                        icon="heroicon-o-paper-airplane"
                        heading="Nessun messaggio programmato"
                        description="Crea il primo con «Nuovo messaggio»."
                    />
                @else
                    <table class="gest-scheduled-table">
                        <thead>
                            <tr><th>Data e ora</th><th>Paziente</th><th>Invio</th><th>Testo</th><th>Stato</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                                <tr wire:key="message-{{ $message->id }}" @class(['gest-scheduled-done' => ! $message->isPending()])>
                                    <td class="gest-nowrap">{{ $message->send_at->copy()->setTimezone(config('gestionale.timezone'))->format('d-m-Y H:i') }}</td>
                                    <td>{{ $message->patient?->full_name ?? '—' }}</td>
                                    <td>{{ \App\Models\ScheduledMessage::CHANNELS[$message->channel] ?? $message->channel }}</td>
                                    <td class="gest-scheduled-text">@if (filled($message->subject))<strong>{{ $message->subject }}</strong><br>@endif{{ \Illuminate\Support\Str::limit($message->body, 120) }}</td>
                                    <td>
                                        <span @class(['gest-scheduled-status', 'gest-scheduled-status-'.($message->isSent() ? 'sent' : ($message->failed_at ? 'failed' : ($message->isWhatsappDue() ? 'due' : 'pending')))])
                                              @if ($message->error) title="{{ $message->error }}" @endif>{{ $message->statusLabel() }}</span>
                                    </td>
                                    <td class="gest-scheduled-actions">
                                        @if ($message->isWhatsappDue() && ($url = $message->whatsappUrl()))
                                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="gest-ev-btn gest-ev-btn-primary"
                                               x-on:click="$wire.markWhatsappSent({{ $message->id }})">Apri WhatsApp</a>
                                        @endif
                                        @if ($message->isPending())
                                            <button type="button" class="gest-ev-btn" wire:click="mountAction('editMessage', { id: {{ $message->id }} })">Modifica</button>
                                            <button type="button" class="gest-ev-btn" wire:click="mountAction('deleteMessage', { id: {{ $message->id }} })">Elimina</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
