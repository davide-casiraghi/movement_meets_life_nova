<x-filament-panels::page>
    @php($summary = $this->getSummary())

    @if ($summary->isNotEmpty())
        <section class="gest-rsa-summary">
            <h2>Riepilogo</h2>
            <div class="gest-rsa-summary-table">
                <table>
                    <thead>
                        <tr>
                            <th>Mese</th>
                            <th>RSA</th>
                            <th class="num">Ore</th>
                            <th class="num">Importo</th>
                            <th class="num">Fatturato</th>
                            <th class="num">Da fatturare</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary as $row)
                            <tr wire:key="rsa-summary-{{ $row['rsa']->id }}-{{ $row['year'] }}-{{ $row['month'] }}">
                                <td>{{ $row['label'] }}</td>
                                <td><span class="gest-rsa-dot" style="background: {{ $row['rsa']->color }}"></span>{{ $row['rsa']->name }}</td>
                                <td class="num">{{ \App\Models\RsaDay::hoursText($row['hours']) }}</td>
                                <td class="num">{{ \App\Filament\Pages\GiornateRsa::money($row['amount']) }}</td>
                                <td class="num">{{ \App\Filament\Pages\GiornateRsa::money($row['billed']) }}</td>
                                <td @class(['num', 'gest-rsa-to-bill' => $row['to_bill'] > 0])>
                                    {{ \App\Filament\Pages\GiornateRsa::money($row['to_bill']) }}
                                    @if ($row['to_bill_hours'] > 0)<span class="gest-rsa-summary-hours">({{ \App\Models\RsaDay::hoursText($row['to_bill_hours']) }} ore)</span>@endif
                                </td>
                                <td class="actions">
                                    @if ($row['to_bill'] > 0)
                                        @can('create', \App\Models\Invoice::class)
                                            <x-filament::button tag="a" size="sm" icon="heroicon-m-document-plus" :href="\App\Filament\Pages\GiornateRsa::billMonthUrl($row['rsa'], $row['year'], $row['month'])">
                                                Fattura il mese
                                            </x-filament::button>
                                        @endcan
                                    @else
                                        <span class="gest-rsa-billed">Fatturato</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section>
        <h2 class="gest-rsa-days-title">Giornate</h2>
        {{ $this->table }}
    </section>
</x-filament-panels::page>
