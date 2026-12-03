{{--
    A scale of the "Scale di valutazione" (App\Scales\Scale), in four modes:
    - preview: the empty scale (Schede di valutazione › Anteprima);
    - show:    a result, read only ($result), in the Valutazioni tab;
    - edit:    the physiotherapist fills it in (Livewire: answers, notes);
    - patient: the public questionnaire page (form inputs answers[qN]); no part of the physiotherapist.
    The questionnaire and "Parte del terapista" (total, observations, interpretation).
--}}
@php
    $mode ??= 'preview';
    $result ??= null;
    $answers = $result?->answers() ?? ($answers ?? []);
    $interactive = in_array($mode, ['edit', 'patient'], true);
    $total = $scale::score($answers);
    $current = $scale::interpretation($total);
    $kinds = [
        'yesno' => ['gest-yn', 'gest-yn-question', 'gest-yn-answers', 'gest-yn-answer', 'gest-yn-default'],
        'scale' => ['gest-nprs', 'gest-nprs-label', 'gest-nprs-values', 'gest-nprs-value', 'gest-nprs-default'],
        'choice' => ['gest-mc', 'gest-mc-question', 'gest-mc-options', 'gest-mc-option', 'gest-mc-default'],
    ];
@endphp

<div class="gest-scale gest-scale-{{ $mode }}"
     @if ($interactive)
         x-data="{
            answers: {{ $mode === 'edit' ? '$wire.entangle(\'answers\')' : \Illuminate\Support\Js::from((object) $answers) }},
            missing: [],
            {{-- The patient gets only the keys of the questions: no scores, no interpretation. --}}
            scoring: {{ \Illuminate\Support\Js::from($mode === 'patient' ? ['scores' => array_fill_keys($scale::questionKeys(), (object) []), 'ranges' => []] : $scale::scoring()) }},
            choose(key, value) { this.answers = { ...this.answers, [key]: value }; this.missing = this.missing.filter((k) => k !== key); },
            get total() { return Object.entries(this.scoring.scores).reduce((sum, [key, scores]) => sum + (scores[this.answers[key]] ?? 0), 0); },
            get range() { return this.scoring.ranges.find((r) => this.total >= r.min && this.total <= r.max) ?? null; },
         }"
     @endif
     @if ($mode === 'patient')
         x-on:submit.window="missing = Object.keys(scoring.scores).filter((key) => ! answers[key]); if (missing.length) { $event.preventDefault(); $nextTick(() => document.querySelector('.gest-missing')?.scrollIntoView({ behavior: 'smooth', block: 'center' })); }"
     @endif
>
    <div class="gest-scale-questions">
        @foreach ($scale::questions() as $question)
            @php([$box, $textClass, $listClass, $itemClass, $chosenClass] = $kinds[$question['type']])
            @php($key = $question['key'])
            <div class="{{ $box }}" @if ($interactive) x-bind:class="missing.includes(@js($key)) && 'gest-missing'" @endif>
                <p class="{{ $textClass }}">{{ $question['number'] }}. {{ $question['text'] }}</p>
                <div class="{{ $listClass }}">
                    @foreach ($question['options'] as $value => $option)
                        @if ($interactive)
                            <button type="button" class="{{ $itemClass }}" x-on:click="choose(@js($key), @js((string) $value))" x-bind:class="answers[@js($key)] === @js((string) $value) && @js($chosenClass)">{{ $option['label'] }}</button>
                        @else
                            <span @class([$itemClass, $chosenClass => ($answers[$key] ?? null) === (string) $value])>{{ $option['label'] }}</span>
                        @endif
                    @endforeach
                </div>
                @if ($question['hint'])
                    <p class="gest-scale-hint">{{ $question['hint'] }}</p>
                @endif
                @if ($mode === 'patient')
                    <input type="hidden" name="answers[{{ $key }}]" x-bind:value="answers[@js($key)] ?? ''">
                @endif
            </div>
        @endforeach
    </div>

    @if ($mode === 'patient')
        <div class="error-box" x-cloak x-show="missing.length">Rispondi a tutte le domande evidenziate.</div>
    @else
        {{-- Never shown to the patient. --}}
        <section class="gest-scale-therapist" aria-label="Parte del terapista">
            <h3>Parte del terapista <span>Non visibile al paziente</span></h3>
            <div class="gest-total">
                <span class="gest-total-label">Totale:</span>
                <span class="gest-total-value">
                    @if ($interactive)<span x-text="total">{{ $total }}</span>@else{{ $total }}@endif
                    <small>/ {{ $scale::maxScore() }}</small>
                </span>
            </div>

            <div class="gest-scale-notes">
                <strong>Osservazioni:</strong>
                @if ($mode === 'edit')
                    <textarea wire:model="notes" rows="4" placeholder="Scrivi le tue osservazioni..." aria-label="Osservazioni"></textarea>
                @elseif ($mode === 'show' && $result && auth()->user()?->can('update', $result))
                    {{-- Stays editable after the scale is filled in (also when the patient filled it in). --}}
                    <div wire:key="scale-notes-{{ $result::scale()::key() }}-{{ $result->id }}"
                         x-data="{ notes: @js((string) $result->notes), saved: @js((string) $result->notes) }">
                        <textarea x-model="notes" rows="4" maxlength="5000" placeholder="Scrivi le tue osservazioni..." aria-label="Osservazioni"></textarea>
                        <div class="gest-scale-notes-actions" x-show="notes !== saved" x-cloak>
                            <button type="button" class="gest-ev-btn" x-on:click="notes = saved">Annulla</button>
                            <button type="button" class="gest-ev-btn gest-ev-btn-primary"
                                    x-on:click="$wire.saveScaleNotes(@js($result::scale()::key().'-'.$result->id), notes).then((ok) => { if (ok) saved = notes })">Salva osservazioni</button>
                        </div>
                    </div>
                @elseif ($mode === 'show')
                    <p>{{ filled($result?->notes) ? $result->notes : '—' }}</p>
                @endif
            </div>

            @if ($scale::interpretations())
                <div class="gest-scale-interpretation">
                    <h4>Interpretazione del risultato</h4>
                    @foreach ($scale::interpretations() as $range)
                        <p @if ($interactive) x-bind:class="range?.min === @js($range['min']) && 'gest-scale-range-on'" @else @class(['gest-scale-range-on' => $mode === 'show' && $current === $range]) @endif>
                            <strong>{{ $range['label'] }}:</strong><br>{{ $range['text'] }}
                        </p>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
