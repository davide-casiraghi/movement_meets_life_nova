<x-mail::patient-message>
@foreach (preg_split('/\n\s*\n/', $body) as $paragraph)
{!! nl2br(e($paragraph)) !!}

@endforeach
</x-mail::patient-message>
