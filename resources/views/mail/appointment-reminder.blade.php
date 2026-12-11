<x-mail::patient-message>
Gentile {{ $firstName }},

@if ($patientName !== '')
le ricordiamo l’appuntamento di {{ $patientName }}: {{ $when }}{{ $address !== '' ? ', in '.$address : '' }}.
@else
le ricordiamo il suo appuntamento di {{ $when }}{{ $address !== '' ? ', in '.$address : '' }}.
@endif

Se non può venire, risponda a questa email: così possiamo offrire l’orario a un altro paziente.

{{ $studio }}
@if ($stopUrl !== '')

<small>Non vuole più ricevere promemoria? [Disattivali qui]({{ $stopUrl }})</small>
@endif
</x-mail::patient-message>
