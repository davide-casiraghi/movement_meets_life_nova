<x-mail::patient-message>
Ciao {{ $firstName }},

ti chiederei di leggere e firmare questi documenti: **{{ $documents }}**.

Puoi farlo dal telefono o dal computer: leggi i documenti, scegli se dare i consensi e firma con il dito o il mouse.

<x-mail::button :url="$url">
Leggi e firma
</x-mail::button>

Il link vale {{ $days }} giorni e si può usare una sola volta. Per proteggere i tuoi dati, prima di iniziare ti verrà chiesta la data di nascita del paziente. Dopo la firma riceverai una copia dei documenti firmati.

Se non ti aspettavi questa email, ignorala.
</x-mail::patient-message>
