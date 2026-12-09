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
    // "Stampa cartella": read only, without the buttons to change the observations.
    $print ??= false;
    $answers = $result?->answers() ?? ($answers ?? []);
    $interactive = in_array($mode, ['edit', 'patient'], true);
    $total = $scale::total($answers);
    $current = $scale::interpretation($total, $answers);
    // The interpretations to highlight (one per group: e.g. CAIT, left and right ankle).
    $holding = $scale::holdingInterpretations($total, $answers);
    $kinds = [
        'yesno' => ['gest-yn', 'gest-yn-question', 'gest-yn-answers', 'gest-yn-answer', 'gest-yn-default'],
        'scale' => ['gest-nprs', 'gest-nprs-label', 'gest-nprs-values', 'gest-nprs-value', 'gest-nprs-default'],
        'choice' => ['gest-mc', 'gest-mc-question', 'gest-mc-options', 'gest-mc-option', 'gest-mc-default'],
        'text' => ['gest-mc gest-scale-text', 'gest-mc-question', '', '', ''],
        'measure' => ['gest-mc gest-scale-measure', 'gest-mc-question', '', '', ''],
    ];
@endphp

<div class="gest-scale gest-scale-{{ $mode }}"
     @if ($interactive)
         x-data="{
            answers: {{ $mode === 'edit' ? '$wire.entangle(\'answers\')' : \Illuminate\Support\Js::from((object) $answers) }},
            missing: [],
            {{-- The patient gets only the keys of the questions: no scores, no interpretation. --}}
            scoring: {{ \Illuminate\Support\Js::from($mode === 'patient' ? ['scores' => (object) [], 'required' => $scale::requiredKeys(), 'ranges' => []] : $scale::scoring()) }},
            {{-- A second click on the answer of an optional question takes it away. --}}
            {{-- VAS: the X where the line is clicked (or moved with the arrows), the value 0-10 from its position. --}}
            {{-- max: 10, or 100 for a line from 0 to 100 (RC-QOL). --}}
            place(key, event, max) { const box = event.currentTarget.getBoundingClientRect(); const value = Math.round(Math.min(1, Math.max(0, (event.clientX - box.left) / box.width)) * max); this.answers = { ...this.answers, [key]: String(value) }; this.missing = this.missing.filter((k) => k !== key); },
            step(key, delta, max) { const now = this.answers[key] === null || this.answers[key] === undefined || this.answers[key] === '' ? Math.round(max / 2) - delta : Number(this.answers[key]); this.answers = { ...this.answers, [key]: String(Math.min(max, Math.max(0, now + delta))) }; this.missing = this.missing.filter((k) => k !== key); },
            choose(key, value) { const off = this.answers[key] === value && ! this.scoring.required.includes(key); this.answers = { ...this.answers, [key]: off ? null : value }; this.missing = this.missing.filter((k) => k !== key); },
            get points() { return Object.entries(this.scoring.scores).reduce((sum, [key, scores]) => sum + (scores[this.answers[key]] ?? 0), 0); },
            get possible() { return Object.entries(this.scoring.scores).reduce((sum, [key, scores]) => sum + (scores[this.answers[key]] !== undefined ? Math.max(...Object.values(scores)) : 0), 0); },
            {{-- Performance tests: results from the measures ("12,5" or "12.5"). --}}
            get results() { return Object.fromEntries(Object.entries(this.scoring.results ?? {}).map(([key, result]) => { const values = result.items.map((item) => parseFloat(String(this.answers[item] ?? '').replace(',', '.'))).filter((value) => ! isNaN(value)); const mean = values.length ? values.reduce((a, b) => a + b, 0) / values.length : null; const value = result.op === 'rate' ? (mean ? result.factor / mean : null) : mean; const factor = 10 ** result.decimals; return [key, value === null ? null : Math.round(value * factor) / factor]; })); },
            get total() { if (this.scoring.main) return this.results[this.scoring.main]; return ! this.scoring.percent ? this.points : (this.possible ? Math.round(this.points / this.possible * 1000) / 10 : 0); },
            {{-- The indexes of the ranges of the result (Scale::holdingInterpretations(): with 'on', the last rule that holds of each group). --}}
            get rangesOn() { const ranges = this.scoring.ranges; if (ranges.some((r) => r.on || r.group)) { const scores = this.domainScores; const last = {}; ranges.forEach((r, index) => { const value = r.on ? scores[r.on] : this.total; if (value !== null && value !== undefined && value >= r.min && value <= r.max) last[r.group ?? ''] = index; }); return Object.values(last); } if (! ranges.length || this.total === null || this.total < ranges[0].min) return []; const index = ranges.findIndex((r) => this.total <= r.max); return index < 0 ? [] : [index]; },
            measure(value, decimals) { return value === null ? '—' : value.toLocaleString('it-IT', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }); },
            get domainScores() { return Object.fromEntries(Object.entries(this.scoring.domains ?? {}).map(([key, domain]) => { const points = domain.items.filter((item) => this.scoring.scores[item]?.[this.answers[item]] !== undefined).map((item) => this.scoring.scores[item][this.answers[item]]); const sum = points.reduce((a, b) => a + b, 0); return [key, points.length < domain.min ? null : (domain.sum ? sum : Math.round(sum / points.length * 10) / 10)]; })); },
            number(value) { return value.toLocaleString('it-IT', { maximumFractionDigits: 1 }); },
         }"
     @endif
     @if ($mode === 'patient')
         x-on:submit.window="missing = scoring.required.filter((key) => ! answers[key]); if (missing.length) { $event.preventDefault(); $nextTick(() => document.querySelector('.gest-missing')?.scrollIntoView({ behavior: 'smooth', block: 'center' })); }"
     @endif
>
    @if ($scale::instructions())
        {{-- A blank line in the instructions starts a new paragraph, a single line break a new line. --}}
        <div class="gest-scale-instructions">
            @foreach (preg_split('/\n\s*\n/', $scale::instructions()) as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    @endif

    <div class="gest-scale-questions">
        @foreach ($scale::questions() as $question)
            @php([$box, $textClass, $listClass, $itemClass, $chosenClass] = $kinds[$question['type']])
            @php($key = $question['key'])
            @if ($question['section'])
                <p class="gest-scale-section">{{ $question['section'] }}</p>
            @endif
            <div @class([$box, 'gest-scale-stacked' => $question['stacked']]) @if ($interactive) x-bind:class="missing.includes(@js($key)) && 'gest-missing'" @endif>
                <p class="{{ $textClass }}">{{ ($question['number'] !== null ? ($question['code'] ?? $question['number']).'. ' : '').$question['text'] }}</p>
                @if ($question['intro'])
                    <ul class="gest-scale-intro">
                        @foreach ($question['intro'] as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($question['type'] === 'measure')
                    @php($unit = $question['measure']['unit'])
                    <div class="gest-scale-measure-field">
                        @if ($mode === 'edit')
                            <input type="text" inputmode="decimal" maxlength="10" x-bind:value="answers[@js($key)] ?? ''" x-on:input="answers = { ...answers, [@js($key)]: $event.target.value }" aria-label="{{ $question['text'] }}">
                        @elseif ($mode === 'patient')
                            <input type="text" inputmode="decimal" maxlength="10" name="answers[{{ $key }}]" value="{{ $answers[$key] ?? '' }}" aria-label="{{ $question['text'] }}">
                        @elseif ($mode === 'show')
                            <strong>{{ is_numeric($answers[$key] ?? null) ? $scale::formatMeasure((float) $answers[$key], $question['measure']['decimals']) : '—' }}</strong>
                        @else
                            <span class="gest-scale-measure-empty"></span>
                        @endif
                        <span>{{ $unit }}</span>
                    </div>
                @elseif ($question['type'] === 'text')
                    @if ($mode === 'patient')
                        <textarea name="answers[{{ $key }}]" rows="4" maxlength="{{ \App\Scales\Scale::TEXT_MAX }}" aria-label="{{ $question['text'] }}">{{ $answers[$key] ?? '' }}</textarea>
                    @elseif ($mode === 'edit')
                        <textarea rows="4" maxlength="{{ \App\Scales\Scale::TEXT_MAX }}" x-bind:value="answers[@js($key)] ?? ''" x-on:input="answers = { ...answers, [@js($key)]: $event.target.value }" aria-label="{{ $question['text'] }}"></textarea>
                    @elseif ($mode === 'show')
                        <p class="gest-scale-text-answer">{{ filled($answers[$key] ?? null) ? $answers[$key] : '—' }}</p>
                    @else
                        <div class="gest-scale-text-empty"></div>
                    @endif
                @elseif ($question['vas'])
                    {{-- VAS: a line with the two ends; the X where the patient clicks. --}}
                    @php($chosen = $answers[$key] ?? null)
                    {{-- The value estimated: 0-10, or 0-100 (RC-QOL, a line from 0 to 100). --}}
                    @php($max = $question['vas']['max'] ?? 10)
                    {{-- Shown out of "scale" (KJOC: the mm of the line out of 10, 85 -> 8,5 / 10). --}}
                    @php($shownMax = $question['vas']['scale'] ?? $max)
                    <div class="gest-vas">
                        @if ($interactive)
                            <div class="gest-vas-line" role="slider" tabindex="0" aria-label="{{ $question['text'] }}" aria-valuemin="0" aria-valuemax="{{ $max }}"
                                 x-bind:aria-valuenow="answers[@js($key)] ?? null"
                                 x-on:click="place(@js($key), $event, {{ $max }})"
                                 x-on:keydown.arrow-left.prevent="step(@js($key), -1, {{ $max }})" x-on:keydown.arrow-right.prevent="step(@js($key), 1, {{ $max }})">
                                <span class="gest-vas-x" x-cloak x-show="answers[@js($key)] !== null && answers[@js($key)] !== undefined && answers[@js($key)] !== ''" x-bind:style="'left: ' + (Number(answers[@js($key)]) * 100 / {{ $max }}) + '%'">✕</span>
                            </div>
                        @else
                            <div class="gest-vas-line">
                                @if (is_numeric($chosen))
                                    <span class="gest-vas-x" style="left: {{ (int) $chosen * 100 / $max }}%">✕</span>
                                @endif
                            </div>
                        @endif
                        <div class="gest-vas-ends"><span>{{ $question['vas']['worst'] }}</span><span>{{ $question['vas']['best'] }}</span></div>
                        @if ($mode === 'edit')
                            <p class="gest-vas-value">Valore stimato: <strong x-text="answers[@js($key)] === null || answers[@js($key)] === undefined || answers[@js($key)] === '' ? '—' : (Number(answers[@js($key)]) * {{ $shownMax }} / {{ $max }}).toLocaleString('it-IT', { maximumFractionDigits: 1 })"></strong> / {{ $shownMax }}</p>
                        @elseif ($mode === 'show')
                            <p class="gest-vas-value">Valore stimato: <strong>{{ is_numeric($chosen) ? \App\Scales\Scale::formatScore((int) $chosen * $shownMax / $max) : '—' }}</strong> / {{ $shownMax }}</p>
                        @endif
                    </div>
                @else
                    {{-- Options by group (8A / 8B / 8C) or all together. --}}
                    @foreach (collect($question['options'])->groupBy(fn ($option) => $option['group'] ?? '', true) as $group => $options)
                        @if ($group !== '')
                            @if (! $loop->first)<p class="gest-scale-or">Oppure</p>@endif
                            <p class="gest-scale-group"><strong>{{ $question['number'] }}{{ $group }}.</strong> {{ $question['groups'][$group] }}</p>
                        @endif
                        <div class="{{ $listClass }}">
                            @foreach ($options as $value => $option)
                                @php($points = $question['number'] !== null && $question['type'] === 'choice' && ! $scale::domains() ? ' ('.$scale::formatScore($option['score']).')' : '')
                                @if ($interactive)
                                    <button type="button" class="{{ $itemClass }}" x-on:click="choose(@js($key), @js((string) $value))" x-bind:class="answers[@js($key)] === @js((string) $value) && @js($chosenClass)">{{ $option['label'] }}@if ($mode !== 'patient' && $points)<small class="gest-scale-points">{{ $points }}</small>@endif</button>
                                @else
                                    <span @class([$itemClass, $chosenClass => ($answers[$key] ?? null) === (string) $value])>{{ $option['label'] }}@if ($points)<small class="gest-scale-points">{{ $points }}</small>@endif</span>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                @endif

                @if ($question['hint'])
                    <p class="gest-scale-hint">{{ $question['hint'] }}</p>
                @endif
                @if ($mode === 'patient' && ! in_array($question['type'], ['text', 'measure'], true))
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
            @if ($scale::isPerformanceTest())
                {{-- The results computed from the measures. --}}
                <div class="gest-scale-domains">
                    @foreach ($scale::resultValues($answers) as $key => $measured)
                        <div class="gest-scale-domain">
                            <span>{{ $measured['label'] }}</span>
                            <strong>@if ($interactive)<span x-text="measure(results[@js($key)], {{ $measured['decimals'] }})">{{ $measured['value'] === null ? '—' : $scale::formatMeasure($measured['value'], $measured['decimals']) }}</span>@else{{ $measured['value'] === null ? '—' : $scale::formatMeasure($measured['value'], $measured['decimals']) }}@endif<small> {{ $measured['unit'] }}</small></strong>
                        </div>
                    @endforeach
                    @if ($scale::resultsNote())
                        <p class="gest-scale-domains-note">{{ $scale::resultsNote() }}</p>
                    @endif
                </div>
            @elseif ($scale::domains())
                {{-- The score of each domain (and the total, when the scale has one). --}}
                @if ($scale::showTotal())
                    <div class="gest-total">
                        <span class="gest-total-label">Totale:</span>
                        <span class="gest-total-value">
                            @if ($interactive)<span x-text="number(total)">{{ $scale::formatScore($total) }}</span>@else{{ $scale::formatScore($total) }}@endif
                            <small>/ {{ $scale::formatScore($scale::totalMax()) }}</small>
                        </span>
                    </div>
                @endif
                <div class="gest-scale-domains">
                    @foreach ($scale::domainScores($answers) as $key => $domain)
                        <div class="gest-scale-domain">
                            <span>{{ $domain['label'] }}</span>
                            <strong>@if ($interactive)<span x-text="domainScores[@js($key)] === null ? '—' : number(domainScores[@js($key)])">{{ $domain['score'] === null ? '—' : $scale::formatScore($domain['score']) }}</span>@else{{ $domain['score'] === null ? '—' : $scale::formatScore($domain['score']) }}@endif<small> / {{ $scale::formatScore($domain['max']) }}</small></strong>
                        </div>
                    @endforeach
                    @if ($scale::domainsNote())
                        <p class="gest-scale-domains-note">{{ $scale::domainsNote() }}</p>
                    @endif
                </div>
            @else
                <div class="gest-total">
                    <span class="gest-total-label">Totale:</span>
                    <span class="gest-total-value">
                        @if ($scale::percentOfAnswered())
                            {{-- Points / (highest points of the questions answered) x 100. --}}
                            @if ($interactive)<span x-text="number(total) + '%'">{{ $scale::formatScore($total) }}%</span>@else{{ $scale::formatScore($total) }}%@endif
                            <small>@if ($interactive)<span x-text="number(points) + ' / ' + number(possible) + ' punti'"></span>@else{{ $scale::formatScore($scale::score($answers)) }} / {{ $scale::formatScore($scale::answeredMax($answers)) }} punti @endif</small>
                        @else
                            @if ($interactive)<span x-text="number(total)">{{ $scale::formatScore($total) }}</span>@else{{ $scale::formatScore($total) }}@endif
                            <small>/ {{ $scale::formatScore($scale::maxScore()) }}</small>
                        @endif
                    </span>
                </div>
                @if ($scale::totalNote())
                    <p class="gest-scale-total-note">{{ $scale::totalNote() }}</p>
                @endif
            @endif

            <div class="gest-scale-notes">
                <strong>Osservazioni:</strong>
                @if ($mode === 'edit')
                    <textarea wire:model="notes" rows="4" placeholder="Scrivi le tue osservazioni..." aria-label="Osservazioni"></textarea>
                @elseif ($mode === 'show' && ! $print && $result && auth()->user()?->can('update', $result))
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

            <div class="gest-scale-interpretation">
                <h4>Interpretazione del risultato</h4>
                @forelse ($scale::interpretations() as $range)
                    <p @if ($interactive) x-bind:class="rangesOn.includes(@js($loop->index)) && 'gest-scale-range-on'" @else @class(['gest-scale-range-on' => $mode === 'show' && in_array($loop->index, $holding, true)]) @endif>
                        <strong>{{ $range['label'] }}:</strong><br>{{ $range['text'] }}
                    </p>
                @empty
                    <p class="gest-scale-no-bands">{{ $scale::NO_BANDS }}</p>
                @endforelse
                @if ($scale::scoreReading())
                    <p class="gest-scale-reading"><strong>Come leggere il punteggio:</strong> {{ $scale::scoreReading() }}</p>
                @endif
            </div>

            @if ($scale::therapistNote())
                {{-- A blank line in the note starts a new paragraph. --}}
                <aside class="gest-scale-therapist-note">
                    @foreach (preg_split('/\n\s*\n/', $scale::therapistNote()) as $paragraph)
                        <p>@if ($loop->first)<strong>Nota per il terapista:</strong> @endif{{ $paragraph }}</p>
                    @endforeach
                </aside>
            @endif
        </section>
    @endif
</div>
