@extends('fisio.layout')

@section('title'){{ __('fisio.contact.title') }}@endsection
@section('description'){{ __('fisio.contact.meta_description') }}@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-5 pt-14 lg:px-8">
        <h1 class="text-4xl font-bold sm:text-5xl">{{ __('fisio.contact.heading') }}</h1>
        <p class="mt-5 max-w-prose text-xl leading-relaxed">{{ __('fisio.contact.intro') }}</p>

        <div class="mt-12 grid gap-14 lg:grid-cols-2">
            <div>
                @if (session('success'))
                    <p role="status" class="mb-6 rounded-lg bg-primary-50 p-5 text-lg font-semibold">{{ session('success') }}</p>
                @endif
                <form method="POST" action="{{ route('fisio.contact.store') }}" class="space-y-5">
                    @csrf
                    @honeypot
                    @foreach (['name' => ['text', 'given-name'], 'surname' => ['text', 'family-name'], 'email' => ['email', 'email']] as $field => [$type, $autocomplete])
                        <div>
                            <label for="{{ $field }}" class="font-semibold">{{ __('fisio.contact.'.$field) }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" value="{{ old($field) }}" required maxlength="255" class="mt-1 block w-full rounded-lg border-primary-300" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                            @error($field)<p id="{{ $field }}-error" class="mt-1 text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div>
                        <label for="message" class="font-semibold">{{ __('fisio.contact.message') }}</label>
                        <textarea id="message" name="message" rows="6" required class="mt-1 block w-full rounded-lg border-primary-300" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                        @error('message')<p id="message-error" class="mt-1 text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <p>{{ __('fisio.contact.privacy') }} <a class="fisio-link" href="{{ route('fisio.privacy') }}">{{ __('fisio.nav.privacy') }}</a>.</p>
                    <button type="submit" class="fisio-button">{{ __('fisio.contact.send') }}</button>
                </form>
            </div>
            <div class="space-y-10">
                <a href="{{ route('fisio.whatsapp') }}" rel="nofollow" class="fisio-button fisio-button-light">{{ __('fisio.whatsapp') }}</a>
                @include('fisio.partials.where')
            </div>
        </div>
    </div>
@endsection
