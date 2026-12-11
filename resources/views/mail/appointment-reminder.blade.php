<x-mail::patient-message>
Gentile {{ $firstName }},

le ricordiamo il suo appuntamento di {{ $when }}{{ $address !== '' ? ', in '.$address : '' }}.

Se non può venire, risponda a questa email: così possiamo offrire l’orario a un altro paziente.

{{ $studio }}
</x-mail::patient-message>
