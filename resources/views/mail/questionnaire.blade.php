<x-mail::message>
Ciao {{ $firstName }},

{{ $studio ?: 'lo studio' }} ti chiede di compilare un breve questionario. Bastano pochi minuti.

<x-mail::button :url="$url">
Compila il questionario
</x-mail::button>

Il link vale {{ $days }} giorni e si può usare una sola volta. Per proteggere i tuoi dati, prima di iniziare ti verrà chiesta la tua data di nascita.

Se non ti aspettavi questa email, ignorala.
</x-mail::message>
