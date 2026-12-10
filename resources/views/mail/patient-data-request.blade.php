<x-mail::patient-message>
@foreach (preg_split('/\n\s*\n/', $body) as $paragraph)
{!! nl2br(e($paragraph)) !!}

@endforeach
<x-mail::button :url="$url">
Completa i tuoi dati
</x-mail::button>

Il link vale {{ $days }} giorni e si può usare una sola volta.

Se non ti aspettavi questa email, ignorala.
</x-mail::patient-message>
