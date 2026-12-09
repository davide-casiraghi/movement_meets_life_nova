{{-- PDF of "Stampa calendario" (dompdf): see App\Services\Gestionale\CalendarPdf. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 28px 48px 28px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; line-height: 1.3; color: #111; }
        .week { page-break-inside: auto; }
        .week + .week { page-break-before: always; }
        h1 { margin: 0 0 6px; font-size: 17px; font-weight: normal; text-align: center; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { padding: 9px 4px; border: 1px solid #d1d5db; background: #efefef; font-size: 12.5px; font-weight: normal; text-align: center; }
        td { padding: 4px 5px 6px; border: 1px solid #d1d5db; vertical-align: top; height: 60px; }
        .event { margin-bottom: 7px; page-break-inside: avoid; }
        .time { color: #374151; }
        .dot { display: inline-block; width: 8px; height: 8px; margin-right: 3px; }
        .patient { color: #1e3a5f; }
        .pro { font-size: 9px; color: #6b7280; }
        .empty { margin-top: 30px; text-align: center; color: #6b7280; }
    </style>
</head>
<body>
    @foreach ($tables as $table)
        <div class="week">
            <h1>{{ $table['title'] }}</h1>
            <table>
                <thead>
                    <tr>
                        @foreach ($table['days'] as $day)
                            <th>{{ $day['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        @foreach ($table['days'] as $day)
                            <td>
                                @foreach ($day['events'] as $event)
                                    <div class="event">
                                        <div class="time"><span class="dot" style="background: {{ $event['color'] }}"></span>{{ $event['time'] }}</div>
                                        @if ($event['patient'])
                                            <div class="patient">{{ $event['patient'] }}</div>
                                        @endif
                                        <div>{{ $event['title'] }}</div>
                                        @if ($event['professional'])
                                            <div class="pro">Professionisti:<br>{{ $event['professional'] }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
