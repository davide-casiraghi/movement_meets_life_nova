<x-mail::message>
Ciao {{ $firstName }},

{{ $inviter }} ti ha invitato ad accedere al gestionale {{ $studio ? 'di '.$studio : 'dello studio' }} come **{{ mb_strtolower($role) }}**.

<x-mail::button :url="$url">
Accetta l'invito
</x-mail::button>

Il link vale {{ $days }} giorni. Al primo accesso ti verrà chiesto di attivare la verifica in due passaggi con un'app di autenticazione (es. Google Authenticator).

Se non ti aspettavi questo invito, ignora questa email.
</x-mail::message>
