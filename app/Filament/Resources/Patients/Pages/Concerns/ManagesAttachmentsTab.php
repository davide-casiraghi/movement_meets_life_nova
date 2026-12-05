<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Models\PatientAttachment;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Allegati" tab of the patient page: the files chosen (PNG, JPG, PDF up to
 * PatientAttachment::MAX_KB, at most MAX_FILES at a time) are shown with their name, which can be
 * changed, and stored only with "Carica"; then the list, download and delete. Every download is
 * written in the access log.
 */
trait ManagesAttachmentsTab
{
    use WithFileUploads;

    /** The files chosen in "Clicca per caricare un allegato", not stored yet (Livewire temporary uploads). */
    public array $attachmentUploads = [];

    /** The names of the files chosen, by the same index (editable). */
    public array $attachmentNames = [];

    public const MAX_FILES = 10;

    /** @return Collection<int, PatientAttachment> the latest first */
    public function patientAttachments(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', PatientAttachment::class), 403);

        return $this->getRecord()->attachments()->with('author.profile')->latest()->latest('id')->get();
    }

    /** Files chosen: the wrong ones are dropped with a message, the others wait for "Carica" with their name. */
    public function updatedAttachmentUploads(): void
    {
        abort_unless(auth()->user()->can('create', PatientAttachment::class), 403);

        $errors = [];
        $kept = [];
        $names = [];
        foreach (array_values($this->attachmentUploads) as $file) {
            $label = is_object($file) && method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : 'file';
            $error = match (true) {
                count($kept) >= self::MAX_FILES => "{$label}: puoi caricare al massimo ".self::MAX_FILES.' file alla volta.',
                Validator::make(['file' => $file], ['file' => ['required', 'file', 'mimes:'.implode(',', PatientAttachment::MIMES)]])->fails() => "{$label}: puoi caricare solo file PNG, JPG o PDF.",
                $file->getSize() > PatientAttachment::MAX_KB * 1024 => "{$label}: il file può essere al massimo di 5MB.",
                default => null,
            };
            if ($error) {
                $errors[] = $error;
                $this->deleteTemporary($file);

                continue;
            }
            $kept[] = $file;
            // A new choice: the original names, to change before "Carica".
            $names[] = $file->getClientOriginalName();
        }

        $this->attachmentUploads = $kept;
        $this->attachmentNames = $names;
        $this->resetErrorBag();
        if ($errors) {
            $this->addError('attachmentUploads', implode(' ', $errors));
        }
    }

    /** The bin next to a file chosen: not stored. */
    public function removeAttachmentUpload(int $index): void
    {
        $this->deleteTemporary($this->attachmentUploads[$index] ?? null);
        unset($this->attachmentUploads[$index], $this->attachmentNames[$index]);
        $this->attachmentUploads = array_values($this->attachmentUploads);
        $this->attachmentNames = array_values($this->attachmentNames);
        $this->resetErrorBag();
    }

    /** "Carica": the files chosen, encrypted, with the names written. */
    public function saveAttachmentUploads(): void
    {
        abort_unless(auth()->user()->can('create', PatientAttachment::class), 403);

        $this->validate(
            [
                'attachmentUploads' => ['required', 'array', 'max:'.self::MAX_FILES],
                'attachmentUploads.*' => ['file', 'mimes:'.implode(',', PatientAttachment::MIMES), 'max:'.PatientAttachment::MAX_KB],
                'attachmentNames.*' => ['nullable', 'string', 'max:'.PatientAttachment::NAME_MAX],
            ],
            [
                'attachmentUploads.required' => 'Scegli almeno un file.',
                'attachmentNames.*.max' => 'Il nome può avere al massimo '.PatientAttachment::NAME_MAX.' caratteri.',
            ],
        );

        $count = 0;
        foreach ($this->attachmentUploads as $i => $file) {
            PatientAttachment::store($this->getRecord(), $file, $this->attachmentNames[$i] ?? null);
            $this->deleteTemporary($file);
            $count++;
        }
        $this->attachmentUploads = [];
        $this->attachmentNames = [];

        Notification::make()->title($count === 1 ? 'Allegato caricato' : "{$count} allegati caricati")->success()->send();
    }

    /** "Annulla": nothing is stored. */
    public function cancelAttachmentUploads(): void
    {
        foreach ($this->attachmentUploads as $file) {
            $this->deleteTemporary($file);
        }
        $this->attachmentUploads = [];
        $this->attachmentNames = [];
        $this->resetErrorBag();
    }

    /** "Scarica": the decrypted file, written in the access log. */
    public function downloadAttachment(int $id): StreamedResponse
    {
        $attachment = $this->findAttachment($id, 'view');
        $attachment->logView();

        return response()->streamDownload(fn () => print ($attachment->contents()), $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
        ]);
    }

    /** "Cancella allegato": the row and the file, for good (written in the access log). */
    public function deleteAttachment(int $id): void
    {
        $this->findAttachment($id, 'delete')->delete();

        Notification::make()->title('Allegato cancellato')->success()->send();
    }

    public static function attachmentSize(PatientAttachment|int $attachment): string
    {
        $bytes = is_int($attachment) ? $attachment : $attachment->size;

        return match (true) {
            $bytes < 1024 => "{$bytes} B",
            $bytes < 1048576 => number_format($bytes / 1024, 2, ',', '.').' KB',
            default => number_format($bytes / 1048576, 2, ',', '.').' MB',
        };
    }

    /** Only an attachment of this patient. */
    private function findAttachment(int $id, string $ability): PatientAttachment
    {
        $attachment = $this->getRecord()->attachments()->find($id);
        abort_unless($attachment && auth()->user()->can($ability, $attachment), 404);

        return $attachment;
    }

    /** The temporary upload of Livewire (not encrypted) is deleted right away. */
    private function deleteTemporary($file): void
    {
        if (is_object($file) && method_exists($file, 'delete')) {
            $file->delete();
        }
    }
}
