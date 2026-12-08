<x-mail::patient-message>
Ciao {{ $firstName }},

in allegato trovi la copia dei documenti che hai firmato il {{ $signedOn }}: **{{ $documents }}**.

Conservala: l'ultima pagina riporta i dati della firma elettronica.

Grazie,<br>
{{ $signature ?: ($studio ?: 'lo studio') }}
</x-mail::patient-message>
