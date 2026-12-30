<?php

namespace App\Http\Livewire;

use App\Enums\ContactPreference;
use App\Services\Gestionale\OnlineBooking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Honeypot\Http\Livewire\Concerns\HoneypotData;
use Spatie\Honeypot\Http\Livewire\Concerns\UsesSpamProtection;

/**
 * "Prenota un trattamento": month calendar with the free days, the free
 * hours of the chosen day, then the patient's details (see OnlineBooking).
 */
class BookTreatment extends Component
{
    use UsesSpamProtection;

    /** "calendar", "details" or "done". */
    #[Locked]
    public string $step = 'calendar';

    /** Shown month, "2026-12". */
    #[Locked]
    public string $month;

    #[Locked]
    public ?string $date = null;

    #[Locked]
    public ?string $time = null;

    public string $first_name = '';

    public string $last_name = '';

    public string $email = '';

    public string $phone = '';

    public ?string $service_id = null;

    public string $main_complaint = '';

    public ?string $main_intensity = null;

    public string $secondary_complaint = '';

    public ?string $secondary_intensity = null;

    public string $question = '';

    public ?string $contact_preference = null;

    public bool $consent = false;

    public HoneypotData $extraFields;

    public function mount(): void
    {
        $this->month = CarbonImmutable::now(config('gestionale.timezone'))->format('Y-m');
        $this->extraFields = new HoneypotData;
    }

    private function booking(): OnlineBooking
    {
        return app(OnlineBooking::class);
    }

    private function monthStart(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->month, config('gestionale.timezone'));
    }

    public function canGoBack(): bool
    {
        return $this->monthStart()->gt(CarbonImmutable::now(config('gestionale.timezone'))->startOfMonth());
    }

    public function canGoForward(): bool
    {
        return $this->monthStart()->addMonth()->lte($this->booking()->lastDay());
    }

    public function previousMonth(): void
    {
        if ($this->canGoBack()) {
            $this->month = $this->monthStart()->subMonth()->format('Y-m');
        }
    }

    public function nextMonth(): void
    {
        if ($this->canGoForward()) {
            $this->month = $this->monthStart()->addMonth()->format('Y-m');
        }
    }

    /** @return array<string, list<string>> free hours of the shown month */
    public function monthSlots(): array
    {
        $start = $this->monthStart();

        return $this->booking()->freeSlots($start, $start->endOfMonth());
    }

    /**
     * Cells of the month grid: null for the blanks before day 1.
     *
     * @return list<?array{date: string, day: int, free: bool, today: bool}>
     */
    public function calendarDays(array $slots): array
    {
        $start = $this->monthStart();
        $today = CarbonImmutable::now(config('gestionale.timezone'))->format('Y-m-d');
        $cells = array_fill(0, $start->dayOfWeekIso - 1, null);

        for ($day = $start; $day->month === $start->month; $day = $day->addDay()) {
            $date = $day->format('Y-m-d');
            $cells[] = ['date' => $date, 'day' => $day->day, 'free' => ! empty($slots[$date]), 'today' => $date === $today];
        }

        return $cells;
    }

    public function selectDate(string $date): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $this->booking()->slotsOn($date) === []) {
            return;
        }

        $this->date = $date;
        $this->time = null;
    }

    public function selectTime(string $time): void
    {
        if ($this->date && in_array($time, $this->booking()->slotsOn($this->date), true)) {
            $this->time = $time;
        }
    }

    public function next(): void
    {
        if ($this->date && $this->time) {
            $this->step = 'details';
        }
    }

    public function back(): void
    {
        $this->step = 'calendar';
    }

    protected function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s().-]{6,30}$/'],
            'service_id' => ['nullable', Rule::in(array_map('strval', array_keys(OnlineBooking::serviceOptions())))],
            'main_complaint' => ['nullable', 'string', 'max:2000'],
            'main_intensity' => ['nullable', Rule::in(['1', '2', '3', '4', '5'])],
            'secondary_complaint' => ['nullable', 'string', 'max:2000'],
            'secondary_intensity' => ['nullable', Rule::in(['1', '2', '3', '4', '5'])],
            'question' => ['nullable', 'string', 'max:2000'],
            'contact_preference' => ['nullable', Rule::enum(ContactPreference::class)],
            'consent' => ['accepted'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => __('booking.errors.required'),
            'email' => __('booking.errors.email'),
            'phone.regex' => __('booking.errors.phone'),
            'consent.accepted' => __('booking.errors.consent'),
            'in' => __('booking.errors.invalid'),
            'enum' => __('booking.errors.invalid'),
            'max' => __('booking.errors.max'),
        ];
    }

    public function submit(): void
    {
        $this->protectAgainstSpam();
        $data = $this->validate();

        $key = 'online-booking:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('time', __('booking.errors.too_many'));

            return;
        }

        $duration = OnlineBooking::durationOf($data['service_id'] ?? null);

        if (! $this->date || ! $this->time || ! $this->booking()->isFree($this->date, $this->time, $duration)) {
            $this->step = 'calendar';
            $this->time = null;
            $this->addError('time', $duration > (int) OnlineBooking::config('duration_minutes')
                ? __('booking.errors.too_long')
                : __('booking.errors.taken'));

            return;
        }

        RateLimiter::hit($key, 3600);

        // Numbers without a country code are Italian.
        if (filled($data['phone']) && ! str_starts_with(trim($data['phone']), '+')) {
            $data['phone'] = '+39 '.trim($data['phone']);
        }

        $this->booking()->book($data + ['date' => $this->date, 'time' => $this->time]);

        $this->step = 'done';
    }

    /** Minutes of the chosen service. */
    public function duration(): int
    {
        return OnlineBooking::durationOf($this->service_id);
    }

    /** "11:00 - 12:00, giovedì, 10 dicembre 2026" (in the language of the page) */
    public function whenLabel(): ?string
    {
        if (! $this->date || ! $this->time) {
            return null;
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $this->date.' '.$this->time, config('gestionale.timezone'))->locale(app()->getLocale());
        $end = $start->addMinutes($this->duration());

        return $start->format('H:i').' - '.$end->format('H:i').', '.$start->translatedFormat(app()->getLocale() === 'en' ? 'l, F j, Y' : 'l, j F Y');
    }

    public function render()
    {
        $slots = $this->step === 'calendar' ? $this->monthSlots() : [];

        return view('livewire.book-treatment', [
            'slots' => $slots,
            'days' => $this->step === 'calendar' ? $this->calendarDays($slots) : [],
            'daySlots' => $this->date && $this->step === 'calendar' ? ($slots[$this->date] ?? $this->booking()->slotsOn($this->date)) : [],
            'monthLabel' => $this->monthStart()->locale(app()->getLocale())->translatedFormat('F Y'),
            'dayLabel' => $this->date ? CarbonImmutable::createFromFormat('!Y-m-d', $this->date, config('gestionale.timezone'))->locale(app()->getLocale())->translatedFormat(app()->getLocale() === 'en' ? 'l, F j' : 'l, j F') : null,
            'professional' => $this->booking()->professionalName(),
            'services' => OnlineBooking::serviceOptions(),
            'preferences' => ContactPreference::cases(),
        ]);
    }
}
