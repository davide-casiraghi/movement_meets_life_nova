<?php

namespace App\Services\Gestionale;

use App\Enums\AppointmentStatus;
use App\Filament\Pages\Calendario;
use App\Models\Appointment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * "Stampa calendario": the events of a period as a PDF (A4 landscape), one table per week with a
 * column for each day; cancelled events and notes are left out. Footer with period, print time and
 * page numbers.
 */
class CalendarPdf
{
    public const MAX_DAYS = 62;

    /** @param  array<int>  $professionals  empty: all (the events without a professional are always included) */
    public static function render(CarbonImmutable $from, CarbonImmutable $to, array $professionals = []): string
    {
        $tz = config('gestionale.timezone');
        $from = $from->setTimezone($tz)->startOfDay();
        $to = $to->setTimezone($tz)->startOfDay();

        $events = Appointment::query()
            ->with(['patient:id,first_name,last_name', 'professional.gestionaleMember', 'professional.profile'])
            ->overlapping($from->utc(), $to->addDay()->utc())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->when($professionals, fn ($q) => $q->where(fn ($q) => $q->whereIn('user_id', $professionals)->orWhereNull('user_id')))
            ->orderBy('starts_at')
            ->get();

        $weeks = [];
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $weeks[$day->isoFormat('GGGG-WW')][] = [
                'label' => Str::upper($day->locale('it')->translatedFormat('l j')),
                'events' => self::eventsOn($events, $day, $tz),
            ];
        }

        $tables = [];
        $cursor = $from;
        foreach ($weeks as $days) {
            $start = $cursor;
            $end = $cursor->addDays(count($days) - 1);
            $tables[] = ['title' => self::period($start, $end).' (Settimana '.$start->isoWeek().')', 'days' => $days];
            $cursor = $end->addDay();
        }

        $title = count($tables) === 1 ? $tables[0]['title'] : self::period($from, $to);
        $footer = $title.' | Stampato il '.CarbonImmutable::now($tz)->format('j/n/Y H:i').' - Pagina {PAGE_NUM} di {PAGE_COUNT}';

        $pdf = Pdf::loadView('pdf.calendar', ['tables' => $tables, 'title' => $title])->setPaper('a4', 'landscape');
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica', 'italic');
        $width = $dompdf->getFontMetrics()->getTextWidth(str_replace(['{PAGE_NUM}', '{PAGE_COUNT}'], ['99', '99'], $footer), $font, 8);
        $canvas->page_text(($canvas->get_width() - $width) / 2, $canvas->get_height() - 28, $footer, $font, 8, [0.33, 0.33, 0.33]);

        return $dompdf->output();
    }

    public static function filename(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return 'calendario-'.$from->format('Y-m-d').'-'.$to->format('Y-m-d').'.pdf';
    }

    /** "Dal 7 al 13 Dicembre 2026", "Dal 28 Dicembre 2026 al 3 Gennaio 2027". */
    public static function period(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $month = fn (CarbonImmutable $d) => Str::ucfirst($d->locale('it')->translatedFormat('F'));

        if ($from->isSameDay($to)) {
            return Str::ucfirst($from->locale('it')->translatedFormat('l')).' '.$from->day.' '.$month($from).' '.$from->year;
        }
        if ($from->year !== $to->year) {
            return "Dal {$from->day} {$month($from)} {$from->year} al {$to->day} {$month($to)} {$to->year}";
        }
        if ($from->month !== $to->month) {
            return "Dal {$from->day} {$month($from)} al {$to->day} {$month($to)} {$to->year}";
        }

        return "Dal {$from->day} al {$to->day} {$month($to)} {$to->year}";
    }

    /** The events of that day: time, colour, patient, title, professional. */
    private static function eventsOn(Collection $events, CarbonImmutable $day, string $tz): array
    {
        return $events
            ->filter(fn (Appointment $a) => $a->starts_at->copy()->setTimezone($tz)->lt($day->addDay()) && $a->ends_at->copy()->setTimezone($tz)->gt($day))
            ->map(fn (Appointment $a) => [
                'time' => $a->starts_at->copy()->setTimezone($tz)->format('H:i').' - '.$a->ends_at->copy()->setTimezone($tz)->format('H:i'),
                'color' => Calendario::eventColor($a),
                'patient' => $a->patient?->full_name,
                'title' => $a->title,
                'professional' => $a->professional?->getFilamentName(),
            ])
            ->values()
            ->all();
    }
}
