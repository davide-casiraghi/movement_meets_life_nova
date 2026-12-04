<x-mail::message>
# {{ $reminder->title }}

{{ $time }}

@if (filled($reminder->description))
{{ $reminder->description }}
@endif

<x-mail::button :url="$url" color="success">
Segna come fatto
</x-mail::button>

@if ($reminder->repeat->minutes())
Riceverai di nuovo questo promemoria ({{ mb_strtolower($reminder->repeat->getLabel()) }}) finché non lo segni come fatto.
@endif
</x-mail::message>
