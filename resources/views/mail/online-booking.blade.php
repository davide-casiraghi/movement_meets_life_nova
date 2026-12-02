<x-mail::message>
# Nuova prenotazione online

**{{ $patient?->full_name }}** ha prenotato dal sito.

- **Quando:** {{ $when }}
- **Prestazione:** {{ $service }}
- **Email:** {{ $patient?->email ?: '—' }}
- **Telefono:** {{ $patient?->mobile ?: '—' }}
- **Preferisce essere contattato con:** {{ $contactPreference ?? 'non indicato' }}

L'appuntamento è nel calendario. L'autovalutazione pre-visita è tra le valutazioni del paziente.

<x-mail::button :url="$url">
Apri la scheda del paziente
</x-mail::button>
</x-mail::message>
