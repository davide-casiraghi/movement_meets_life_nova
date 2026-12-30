{{-- "Prenota un trattamento": App\Http\Livewire\BookTreatment. --}}
@php($cfg = config('gestionale.online_booking'))
@php($hours = intdiv((int) $cfg['duration_minutes'], 60))
@php($minutes = (int) $cfg['duration_minutes'] % 60)
<div class="booking-widget mx-auto mt-16 mb-10 px-4">
    <div @class([
        'mx-auto flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition-all duration-300 md:flex-row',
        'max-w-[800px]' => $step === 'calendar' && ! $date,
        'max-w-[1080px]' => $step !== 'calendar' || $date,
    ])>
        {{-- Left: the session --}}
        <div class="border-b border-gray-200 p-7 md:w-[370px] md:shrink-0 md:border-r md:border-b-0">
            @if ($step === 'details')
                <button type="button" wire:click="back" class="mb-10 flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 text-gray-700 hover:bg-gray-50" aria-label="{{ __('booking.back') }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                </button>
            @endif
            <div class="text-[15px] font-semibold text-[#476788]">{{ $professional }}</div>
            <h3 class="mt-1 text-[26px] font-bold leading-tight text-[#0a2540]">{{ __('booking.title') }}</h3>
            <div class="mt-5 space-y-3 text-[13px] font-semibold text-[#476788]">
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-[#0a2540]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                    {{ $hours ? $hours.' h' : '' }}{{ $minutes ? ' '.$minutes.' min' : '' }}
                </div>
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-[#0a2540]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                    {{ __('booking.location') }}
                </div>
                @if ($step !== 'calendar' && $this->whenLabel())
                    <div class="flex items-start gap-2">
                        <svg class="h-5 w-5 shrink-0 text-[#0a2540]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                        <span>{{ $this->whenLabel() }}</span>
                    </div>
                @endif
            </div>
            <p class="mt-6 text-[15px] leading-relaxed text-[#1a1a1a]">{{ __('booking.description') }}</p>
        </div>

        {{-- Right --}}
        <div class="flex-1 p-7">
            @if ($step === 'calendar')
                <h3 class="text-xl font-bold text-[#0a2540]">{{ __('booking.select_date_time') }}</h3>
                @error('time')<p class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>@enderror

                <div class="mt-6 flex flex-col gap-8 md:flex-row">
                    <div class="md:w-[350px] md:shrink-0">
                        <div class="mb-6 flex items-center justify-center gap-10">
                            <button type="button" wire:click="previousMonth" @disabled(! $this->canGoBack()) class="flex h-9 w-9 items-center justify-center rounded-full text-[#0a2540] hover:bg-primary-50 disabled:cursor-default disabled:text-gray-300 disabled:hover:bg-transparent" aria-label="{{ __('booking.previous_month') }}">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                            </button>
                            <div class="w-32 text-center text-[13px] font-semibold text-[#0a2540]">{{ $monthLabel }}</div>
                            <button type="button" wire:click="nextMonth" @disabled(! $this->canGoForward()) class="flex h-9 w-9 items-center justify-center rounded-full text-[#0a2540] hover:bg-primary-50 disabled:cursor-default disabled:text-gray-300 disabled:hover:bg-transparent" aria-label="{{ __('booking.next_month') }}">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                            </button>
                        </div>
                        <div class="grid grid-cols-7 gap-y-2 text-center">
                            @foreach (__('booking.weekdays') as $weekday)
                                <div class="pb-2 text-[11px] font-medium text-[#476788]">{{ $weekday }}</div>
                            @endforeach
                            @foreach ($days as $cell)
                                @if ($cell === null)
                                    <div></div>
                                @elseif ($cell['free'])
                                    <div class="flex justify-center">
                                        <button type="button" wire:click="selectDate('{{ $cell['date'] }}')" wire:key="day-{{ $cell['date'] }}" @class([
                                            'relative flex h-11 w-11 items-center justify-center rounded-full text-[14px] transition',
                                            'bg-primary-600 font-bold text-white' => $date === $cell['date'],
                                            'bg-primary-50 font-semibold text-primary-700 hover:bg-primary-100' => $date !== $cell['date'],
                                        ])>
                                            {{ $cell['day'] }}
                                            @if ($cell['today'])<span class="absolute bottom-1 h-1 w-1 rounded-full bg-current"></span>@endif
                                        </button>
                                    </div>
                                @else
                                    <div class="relative flex h-11 items-center justify-center text-[14px] text-[#1a1a1a]">
                                        {{ $cell['day'] }}
                                        @if ($cell['today'])<span class="absolute bottom-1 h-1 w-1 rounded-full bg-primary-700"></span>@endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        @if (! collect($days)->filter()->contains('free', true))
                            <p class="mt-6 text-center text-sm text-gray-500">{{ __('booking.no_free_hours') }}</p>
                        @endif
                    </div>

                    @if ($date)
                        <div class="flex-1" wire:key="slots-{{ $date }}">
                            <div class="mb-5 text-[15px] text-[#1a1a1a]">{{ $dayLabel }}</div>
                            {{-- The chosen time shrinks to the left (its right edge slides) while "Avanti" grows in its place. --}}
                            {{-- "selected" is read from $wire once: an x-data written with the server value changed at
                                 every response, and the update reset it, losing the next click. --}}
                            <div class="max-h-[420px] space-y-2.5 overflow-y-auto pr-1" x-data="{ selected: $wire.time }">
                                @foreach ($daySlots as $slot)
                                    <div class="flex h-[52px]" wire:key="slot-{{ $slot }}">
                                        <button type="button"
                                            x-on:click="if (selected !== @js($slot)) { selected = @js($slot); $wire.selectTime(@js($slot)) }"
                                            :class="selected === @js($slot)
                                                ? 'w-1/2 border-[#8a95a5] bg-[#8a95a5] text-white cursor-default'
                                                : 'w-full border-primary-600/60 bg-white text-primary-700 hover:border-primary-600 hover:shadow-[inset_0_0_0_1px_var(--color-primary-600)]'"
                                            class="booking-slot h-full shrink-0 rounded-md border text-[15px] font-bold">{{ $slot }}</button>
                                        <button type="button" wire:click="next"
                                            :class="selected === @js($slot) ? 'ml-1.5 flex-1 opacity-100' : 'pointer-events-none ml-0 w-0 opacity-0'"
                                            :tabindex="selected === @js($slot) ? 0 : -1"
                                            class="booking-slot overflow-hidden whitespace-nowrap rounded-md bg-primary-600 text-[15px] font-bold text-white hover:bg-primary-700">{{ __('booking.next') }}</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @elseif ($step === 'details')
                <form wire:submit="submit" class="max-w-[400px]" novalidate>
                    <x-honeypot livewire-model="extraFields" />
                    <h3 class="text-xl font-bold text-[#0a2540]">{{ __('booking.enter_details') }}</h3>

                    <div class="mt-1 grid grid-cols-2 gap-5">
                        <label class="block">
                            <span class="booking-label">{{ __('booking.first_name') }} *</span>
                            <input type="text" wire:model="first_name" autocomplete="given-name" class="booking-input">
                            @error('first_name')<span class="booking-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="block">
                            <span class="booking-label">{{ __('booking.last_name') }} *</span>
                            <input type="text" wire:model="last_name" autocomplete="family-name" class="booking-input">
                            @error('last_name')<span class="booking-error">{{ $message }}</span>@enderror
                        </label>
                    </div>

                    <label class="mt-6 block">
                        <span class="booking-label">{{ __('booking.email') }} *</span>
                        <input type="email" wire:model="email" autocomplete="email" class="booking-input">
                        @error('email')<span class="booking-error">{{ $message }}</span>@enderror
                    </label>

                    <label class="mt-6 block">
                        <span class="booking-label">{{ __('booking.phone') }}</span>
                        <span class="relative mt-1.5 flex items-center">
                            <span class="pointer-events-none absolute left-3 flex items-center gap-4 text-sm text-gray-700">
                                <span class="inline-flex h-3.5 w-5 overflow-hidden rounded-sm"><span class="w-1/3 bg-[#009246]"></span><span class="w-1/3 bg-white"></span><span class="w-1/3 bg-[#ce2b37]"></span></span>
                                +39
                            </span>
                            <input type="tel" wire:model="phone" autocomplete="tel-national" class="booking-input booking-input-phone mt-0">
                        </span>
                        @error('phone')<span class="booking-error">{{ $message }}</span>@enderror
                    </label>

                    <label class="mt-6 block">
                        <span class="booking-label">{{ __('booking.service') }}</span>
                        <select wire:model="service_id" class="booking-input">
                            <option value="">{{ __('booking.select') }}</option>
                            @foreach ($services as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('service_id')<span class="booking-error">{{ $message }}</span>@enderror
                    </label>

                    @foreach (['main', 'secondary'] as $key)
                        <label class="mt-6 block">
                            <span class="booking-label">{{ __('booking.complaint_'.$key) }}</span>
                            <textarea wire:model="{{ $key }}_complaint" rows="2" class="booking-input"></textarea>
                            @error($key.'_complaint')<span class="booking-error">{{ $message }}</span>@enderror
                        </label>
                        <fieldset class="mt-6">
                            <legend class="booking-label">{{ __('booking.intensity_'.$key) }}</legend>
                            <div class="mt-2 space-y-2.5">
                                @foreach (['1', '2', '3', '4', '5'] as $value)
                                    <label class="flex items-center gap-3 text-sm text-gray-800">
                                        <input type="radio" wire:model="{{ $key }}_intensity" value="{{ $value }}" class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-600">
                                        {{ $value }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <label class="mt-8 block">
                        <span class="booking-label">{{ __('booking.question') }}</span>
                        <textarea wire:model="question" rows="2" class="booking-input"></textarea>
                        @error('question')<span class="booking-error">{{ $message }}</span>@enderror
                    </label>

                    <label class="mt-6 block">
                        <span class="booking-label">{{ __('booking.contact_preference') }}</span>
                        <select wire:model="contact_preference" class="booking-input">
                            <option value="">{{ __('booking.select') }}</option>
                            @foreach ($preferences as $preference)
                                <option value="{{ $preference->value }}">{{ __('booking.contact_preferences.'.$preference->value) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <fieldset class="mt-6">
                        <legend class="booking-label">{{ __('booking.consent_title') }}</legend>
                        <label class="mt-2 flex items-start gap-3 text-[13px] leading-snug text-gray-700">
                            <input type="checkbox" wire:model="consent" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-600">
                            {{ __('booking.consent') }}
                        </label>
                        @error('consent')<span class="booking-error">{{ $message }}</span>@enderror
                    </fieldset>

                    <p class="mt-6 rounded-lg bg-amber-50 px-4 py-3 text-[13px] leading-snug text-amber-900">
                        {{ __('booking.cancellation') }}
                    </p>

                    <p class="mt-4 text-[13px] text-gray-700">
                        {{ __('booking.privacy_before') }}
                        <a href="{{ \App\Support\Site::isFisio() ? route('fisio.privacy') : '/posts/privacy-policy' }}" target="_blank" class="font-semibold text-primary-600 hover:underline">{{ __('booking.privacy_link') }}</a>.
                    </p>

                    <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="mt-8 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-700 disabled:opacity-60">
                        {{ __('booking.submit') }}
                    </button>
                </form>
            @else
                <div class="py-10 text-center md:text-left">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-100 md:mx-0">
                        <svg class="h-7 w-7 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    </div>
                    <h3 class="mt-5 text-xl font-bold text-[#0a2540]">{{ __('booking.done_title') }}</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-gray-700">
                        {!! __('booking.done_text', ['name' => e($first_name), 'when' => e($this->whenLabel())]) !!}
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
