{{-- "Tasse" of the Contabilità: estimate of taxes and contributions of the chosen year. --}}
@if (! $this->taxesSupported())
    <div class="gest-tax-notice">Il prospetto è disponibile solo per il regime forfettario con la Gestione Separata INPS. Controlla regime e cassa in Impostazioni &gt; Dati studio &gt; Fiscalità.</div>
@else
    @php($t = $this->getTaxes())
    @php($e = $t['estimate'])
    @php($p = $t['parameters'])
    @php($percent = fn (float $value) => rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',').'%')
    @php($next = $t['year'] + 1)

    <div class="gest-tax" x-bind:class="hidden && 'gest-tax-hidden'" wire:key="taxes-{{ $t['year'] }}">
        @unless ($t['saved'])
            <div class="gest-tax-notice">Valori del {{ $t['year'] }} ancora da confermare: imposta al {{ $percent($p['substitute_rate']) }}, INPS al {{ $percent($p['inps_rate']) }}{{ $p['first_year'] ? ', primo anno di attività' : '' }}. Apri "Parametri", controllali e salvali.</div>
        @endunless

        <div class="gest-info-card">
            <div class="gest-info-card-header">
                <h2>Stima tasse {{ $t['year'] }}</h2>
                {{ $this->taxParametersAction }}
            </div>
            <div class="gest-info-card-grid">
                <div>
                    <div class="gest-figure-title">Tasse e contributi</div>
                    <div class="gest-figure-sub">Sugli incassi del {{ $t['year'] }}</div>
                    <div class="gest-figure gest-figure-red gest-tax-amount">{{ $this->money($e['total']) }}</div>
                    <div class="gest-figure-sub">{{ number_format($e['share'], 1, ',', '.') }}% degli incassi</div>
                </div>
                <div>
                    <div class="gest-figure-title">Contributi INPS</div>
                    <div class="gest-figure-sub">Gestione Separata, {{ $percent($p['inps_rate']) }}</div>
                    <div class="gest-figure gest-figure-indigo gest-tax-amount">{{ $this->money($e['inps']) }}</div>
                </div>
                <div>
                    <div class="gest-figure-title">Imposta sostitutiva</div>
                    <div class="gest-figure-sub">Regime forfettario, {{ $percent($p['substitute_rate']) }}</div>
                    <div class="gest-figure gest-figure-indigo gest-tax-amount">{{ $this->money($e['tax']) }}</div>
                </div>
            </div>
        </div>

        <div class="gest-tax-columns">
            <div class="gest-info-card">
                <div class="gest-info-card-header"><h2>Come si arriva alla stima</h2></div>
                <table class="gest-tax-table">
                    <tr><th scope="row">Fatture incassate nell'anno<small>Conta la data di incasso, non quella della fattura</small></th><td class="gest-tax-amount">{{ $this->money($t['invoiced']) }}</td></tr>
                    @if ($p['other_revenue'] > 0)
                        <tr><th scope="row">Altri incassi</th><td class="gest-tax-amount">{{ $this->money($p['other_revenue']) }}</td></tr>
                    @endif
                    <tr><th scope="row">Reddito forfettario<small>{{ $percent($p['coefficient']) }} degli incassi: le spese non si deducono</small></th><td class="gest-tax-amount">{{ $this->money($e['income']) }}</td></tr>
                    <tr><th scope="row">Contributi INPS versati nell'anno</th><td class="gest-tax-amount">{{ $e['deducted'] > 0 ? '- ' : '' }}{{ $this->money($e['deducted']) }}</td></tr>
                    <tr class="gest-tax-total"><th scope="row">Reddito tassato</th><td class="gest-tax-amount">{{ $this->money($e['taxable']) }}</td></tr>
                </table>
                @if ($t['unpaid'] > 0)
                    <p class="gest-tax-foot">{{ $t['unpaid'] === 1 ? 'Una fattura' : $t['unpaid'].' fatture' }} del {{ $t['year'] }} ancora da incassare (<span class="gest-tax-amount">{{ $this->money($t['unpaidAmount']) }}</span>): {{ $t['unpaid'] === 1 ? 'non è' : 'non sono' }} nel calcolo.</p>
                @endif
            </div>

            <div class="gest-info-card">
                <div class="gest-info-card-header"><h2>Quando si paga</h2></div>
                <table class="gest-tax-table">
                    <thead><tr><th scope="col">Versamento</th><th scope="col">30 giugno {{ $next }}</th><th scope="col">30 novembre {{ $next }}</th></tr></thead>
                    <tr><th scope="row">Saldo imposta {{ $t['year'] }}</th><td class="gest-tax-amount">{{ $this->money($e['tax_balance']) }}</td><td></td></tr>
                    <tr><th scope="row">Saldo INPS {{ $t['year'] }}</th><td class="gest-tax-amount">{{ $this->money($e['inps_balance']) }}</td><td></td></tr>
                    <tr><th scope="row">Acconto imposta {{ $next }}</th><td class="gest-tax-amount">{{ $this->money($e['tax_first_advance']) }}</td><td class="gest-tax-amount">{{ $this->money($e['tax_second_advance']) }}</td></tr>
                    <tr><th scope="row">Acconto INPS {{ $next }}</th><td class="gest-tax-amount">{{ $this->money($e['inps_first_advance']) }}</td><td class="gest-tax-amount">{{ $this->money($e['inps_second_advance']) }}</td></tr>
                    <tr class="gest-tax-total"><th scope="row">Totale</th><td class="gest-tax-amount">{{ $this->money($e['june']) }}</td><td class="gest-tax-amount">{{ $this->money($e['november']) }}</td></tr>
                </table>
                <p class="gest-tax-foot">Un importo negativo è un credito. Gli acconti seguono il metodo storico. Le date possono slittare per festivi o proroghe.</p>
            </div>

            <div class="gest-info-card">
                <div class="gest-info-card-header"><h2>Quanto mettere da parte</h2></div>
                @if ($t['months'])
                    <table class="gest-tax-table">
                        <thead><tr><th scope="col">Mese</th><th scope="col">Incassato</th><th scope="col">Da parte</th></tr></thead>
                        @foreach ($t['months'] as $month)
                            <tr><th scope="row">{{ $month['label'] }}</th><td class="gest-tax-amount">{{ $this->money($month['revenue']) }}</td><td class="gest-tax-amount">{{ $this->money($month['setAside']) }}</td></tr>
                        @endforeach
                    </table>
                    <p class="gest-tax-foot">Il {{ number_format($e['set_aside_share'], 1, ',', '.') }}% di ogni incasso{{ $p['first_year'] ? ": nel primo anno comprende anche il primo acconto dell'anno dopo" : '' }}.</p>
                @else
                    <p class="gest-tax-foot">Nessuna fattura incassata nel {{ $t['year'] }}.</p>
                @endif
            </div>

            <div class="gest-info-card">
                <div class="gest-info-card-header"><h2>Limite del forfettario</h2></div>
                <div class="gest-tax-amount">{{ $this->money($e['revenue']) }} su {{ $this->money($t['limits']['limit']) }}</div>
                <div class="gest-tax-bar"><div @class(['gest-tax-bar-over' => $e['revenue'] > $t['limits']['limit']]) style="width: {{ min(100, round($t['limitShare'], 1)) }}%"></div></div>
                <p class="gest-tax-foot">Oltre {{ $this->money($t['limits']['limit']) }} si esce dal regime dall'anno dopo, oltre {{ $this->money($t['limits']['exit']) }} subito.
                    @if ($t['limits']['vat_limit'] < $t['limits']['limit'])
                        Per l'IVA il limite resta {{ $this->money($t['limits']['vat_limit']) }}.
                    @endif
                </p>
            </div>
        </div>

        @if ($this->canSeeTaxPlan())
            @php($plan = $this->getTaxPlan())
            @php($hours = fn (float $value) => number_format($value, 0, ',', '.'))
            <div class="gest-info-card">
                <div class="gest-info-card-header">
                    <h2>Il tuo obiettivo</h2>
                    {{ $this->taxPlanAction }}
                </div>
                @if ($plan)
                    <table class="gest-tax-table">
                        <thead><tr><th scope="col">Per avere <span class="gest-tax-amount">{{ $this->money($plan['net']) }}</span> netti all'anno</th><th scope="col">Imposta 5%</th><th scope="col">Imposta 15%</th></tr></thead>
                        <tr class="gest-tax-total"><th scope="row">Incassi al mese</th>@foreach ($plan['columns'] as $c)<td class="gest-tax-amount">{{ $this->money($c['monthly']) }}</td>@endforeach</tr>
                        <tr><th scope="row">Incassi all'anno</th>@foreach ($plan['columns'] as $c)<td class="gest-tax-amount">{{ $this->money($c['revenue']) }}</td>@endforeach</tr>
                        <tr><th scope="row">Tasse e contributi all'anno<small>Dal secondo anno, con i contributi già dedotti</small></th>@foreach ($plan['columns'] as $c)<td class="gest-tax-amount">{{ $this->money($c['taxes']) }}</td>@endforeach</tr>
                        @if ($plan['plan']['hourly_rate'] > 0)
                            <tr><th scope="row">Ore al mese<small>A {{ $this->money($plan['plan']['hourly_rate']) }} l'ora</small></th>@foreach ($plan['columns'] as $c)<td>{{ $hours($c['monthlyHours']) }}</td>@endforeach</tr>
                            <tr><th scope="row">Ore a settimana<small>Lavorando {{ $hours($plan['plan']['weeks']) }} settimane</small></th>@foreach ($plan['columns'] as $c)<td>{{ $hours($c['weeklyHours']) }}</td>@endforeach</tr>
                        @endif
                        <tr><th scope="row">Dopo il primo anno: da pagare a giugno<small>Saldo e primo acconto insieme</small></th>@foreach ($plan['columns'] as $c)<td class="gest-tax-amount">{{ $this->money($c['june']) }}</td>@endforeach</tr>
                        <tr><th scope="row">Dopo il primo anno: da pagare a novembre</th>@foreach ($plan['columns'] as $c)<td class="gest-tax-amount">{{ $this->money($c['november']) }}</td>@endforeach</tr>
                        <tr><th scope="row">Da mettere da parte nel primo anno<small>Quota di ogni incasso</small></th>@foreach ($plan['columns'] as $c)<td>{{ $hours($c['firstYearShare']) }}%</td>@endforeach</tr>
                    </table>
                @else
                    <p class="gest-tax-foot">Indica spese, risparmio e compenso orario: qui vedrai quanto incassare e quante ore lavorare, con l'imposta al 5% e al 15%.</p>
                @endif
            </div>
        @endif

        <p class="gest-tax-foot">È una stima per organizzarti, non sostituisce il calcolo del commercialista.
            @unless ($t['capKnown'])
                Il massimale INPS del {{ $t['year'] }} non è ancora inserito: si usa quello dell'anno più vicino.
            @endunless
        </p>
    </div>
@endif

{{-- A page with a table leaves the modals of its actions to the table, that this tab does not have. --}}
<x-filament-actions::modals />
