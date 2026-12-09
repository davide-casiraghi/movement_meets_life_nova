<x-mail::patient-message>
Ciao {{ $firstName }},

in allegato trovi il trattamento del {{ $date }}.

A presto,<br>
{{ $signature ?: 'lo studio' }}
</x-mail::patient-message>
