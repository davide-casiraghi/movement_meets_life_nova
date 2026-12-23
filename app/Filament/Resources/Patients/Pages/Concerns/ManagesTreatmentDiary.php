<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Models\TreatmentNote;
use App\Services\Gestionale\TreatmentNoteSender;
use App\Models\User;
use App\Support\TemplateHtml;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Diario trattamenti" tab of the patient page: the treatments of the patient,
 * written and changed in place with a small text editor (see note-editor-script).
 */
trait ManagesTreatmentDiary
{
    /** The entry being written: null, "new" or the id of a note. */
    public ?string $editingNote = null;

    public function treatmentNotes(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', TreatmentNote::class), 403);

        return TreatmentNote::query()
            ->where('patient_id', $this->getRecord()->getKey())
            ->with('author.profile')
            ->orderByDesc('treated_on')->orderByDesc('number')
            ->get();
    }

    private function ownNote(int $id): TreatmentNote
    {
        return TreatmentNote::query()->where('patient_id', $this->getRecord()->getKey())->findOrFail($id);
    }

    public function newNote(): void
    {
        abort_unless(auth()->user()->can('create', TreatmentNote::class), 403);
        $this->editingNote = 'new';
    }

    public function editNote(int $id): void
    {
        abort_unless(auth()->user()->can('update', $this->ownNote($id)), 403);
        $this->editingNote = (string) $id;
    }

    public function cancelNote(): void
    {
        $this->editingNote = null;
    }

    /**
     * Called by the editor with the date (Y-m-d) and the HTML of each section (TreatmentNote::FIELDS,
     * by name; a string is the "Trattamento svolto"). The sections left empty are removed.
     */
    public function saveNote(?int $id, ?string $date, array|string|null $fields): void
    {
        $fields = is_array($fields) ? $fields : ['body' => $fields];
        $values = [];
        foreach (array_keys(TreatmentNote::FIELDS) as $field) {
            $html = TemplateHtml::sanitize(mb_substr((string) ($fields[$field] ?? ''), 0, 500_000));
            $values[$field] = trim(html_entity_decode(strip_tags($html))) === '' ? null : $html;
        }
        // "Trattamento svolto" is never null (the text of the treatments written before the sections).
        $values['body'] ??= '';

        $date = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? Carbon::createFromFormat('!Y-m-d', $date) : null;

        if (! $date || $date->year < 1900 || $date->isAfter(now()->addYear())) {
            throw ValidationException::withMessages(['noteDate' => 'Indica una data valida.']);
        }
        if (collect($values)->filter()->isEmpty()) {
            throw ValidationException::withMessages(['noteBody' => 'Scrivi almeno una sezione del trattamento.']);
        }

        if ($id) {
            $note = $this->ownNote($id);
            abort_unless(auth()->user()->can('update', $note), 403);
            $note->update(['treated_on' => $date, ...$values]);
        } else {
            abort_unless(auth()->user()->can('create', TreatmentNote::class), 403);
            DB::transaction(function () use ($date, $values) {
                $patientId = $this->getRecord()->getKey();
                $number = (int) TreatmentNote::query()->where('patient_id', $patientId)->lockForUpdate()->max('number') + 1;
                TreatmentNote::create(['patient_id' => $patientId, 'number' => $number, 'treated_on' => $date, 'created_by' => auth()->id(), ...$values]);
            });
        }

        $this->editingNote = null;
        Notification::make()->title($id ? 'Trattamento aggiornato' : 'Trattamento aggiunto')->success()->send();
    }

    /** Permanent: the dialog says the operation cannot be undone. The access log keeps track of it. */
    public function deleteNote(int $id): void
    {
        $note = $this->ownNote($id);
        abort_unless(auth()->user()->can('delete', $note), 403);

        $note->delete();
        if ($this->editingNote === (string) $id) {
            $this->editingNote = null;
        }
        Notification::make()->title('Trattamento n° '.$note->number.' eliminato')->success()->send();
    }

    /** "Invia esercizi al paziente": the message and the email subject proposed, to be changed before sending. */
    public function noteMessage(int $id): array
    {
        $note = $this->ownNote($id);
        abort_unless(auth()->user()->can('view', $note), 403);

        return ['message' => TreatmentNoteSender::defaultMessage($note), 'subject' => TreatmentNoteSender::defaultSubject($note)];
    }

    /**
     * Sends the message written in "Invia esercizi al paziente": by email right away (returns ''), on
     * WhatsApp returns the wa.me address with the text ready. Null when it was not sent.
     */
    public function sendNote(int $id, string $channel, string $message, ?string $subject = null): ?string
    {
        $note = $this->ownNote($id);
        abort_unless(auth()->user()->can('view', $note), 403);

        if ($problem = TreatmentNoteSender::problem($note, $channel, $message, $subject)) {
            Notification::make()->title($problem)->danger()->send();

            return null;
        }

        try {
            $url = TreatmentNoteSender::send($note, $channel, $message, $subject);
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Invio non riuscito')->body('Riprova tra poco.')->danger()->send();

            return null;
        }

        if ($channel === 'email') {
            Notification::make()->title('Esercizi inviati per email a '.$note->patient->email)->success()->send();
        }

        return $url ?? '';
    }

    /** Other physiotherapists of the practice, for "Condividi" (sharing itself is not built yet). */
    public function otherCollaborators(): int
    {
        return User::healthProfessionals()->whereKeyNot(auth()->id())->count();
    }

    public static function initials(?User $user): string
    {
        return mb_strtoupper(mb_substr(preg_replace('/[^\pL]/u', '', $user?->getFilamentName() ?? '?'), 0, 2)) ?: '?';
    }
}
