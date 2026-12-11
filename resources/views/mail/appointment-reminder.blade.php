<x-mail::patient-message>
Gentile {{ $firstName }},

le ricordiamo il suo appuntamento di {{ $when }}{{ $address !== '' ? ', in '.$address : '' }}.

Se non può venire, risponda a questa email: così possiamo offrire l’orario a un altro paziente.

{{ $studio }}
@if ($stopUrl !== '')

<small>Non vuole più ricevere promemoria? [Disattivali qui]({{ $stopUrl }})</small>
@endif
</x-mail::patient-message>
