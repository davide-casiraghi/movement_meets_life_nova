<x-mail::patient-message>
@if (filled($body))
@foreach (preg_split('/\n\s*\n/', $body) as $paragraph)
{!! nl2br(e($paragraph)) !!}

@endforeach
@else
Ciao {{ $firstName }},

{{ $studio ?: 'lo studio' }} ti chiede di compilare un breve questionario. Bastano pochi minuti.
@endif

<x-mail::button :url="$url">
Compila il questionario
</x-mail::button>

Il link vale {{ $days }} giorni e si può usare una sola volta. Per proteggere i tuoi dati, prima di iniziare ti verrà chiesta la tua data di nascita.

Se non ti aspettavi questa email, ignorala.
</x-mail::patient-message>
