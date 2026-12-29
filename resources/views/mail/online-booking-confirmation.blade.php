<x-mail::patient-message>
{{ $name !== '' ? __('booking.mail.greeting', ['name' => $name]) : __('booking.mail.greeting_no_name') }}

{{ __('booking.mail.intro') }}

- **{{ __('booking.mail.when') }}:** {{ $when }}
@if ($address !== '')
- **{{ __('booking.mail.address') }}:** {{ $address }}
@endif

{{ __('booking.mail.cancellation') }}

@if ($studioEmail !== '' || $phone !== '')
**{{ __('booking.mail.contacts') }}**

@if ($studioEmail !== '')
- {{ __('booking.email') }}: {{ $studioEmail }}
@endif
@if ($phone !== '')
- {{ __('booking.phone') }}: {{ $phone }}
@endif
@endif

{{ __('booking.mail.closing') }}<br>
{{ $sender }}
</x-mail::patient-message>
