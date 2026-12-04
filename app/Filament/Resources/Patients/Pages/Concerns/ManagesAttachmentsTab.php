<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Models\PatientAttachment;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Allegati" tab of the patient page: upload (PNG, JPG, PDF up to PatientAttachment::MAX_KB),
 * list, download and delete. Every download is written in the access log.
 */
trait ManagesAttachmentsTab
{
    use WithFileUploads;

    /** The file chosen in "Clicca per caricare un allegato": stored as soon as it is uploaded. */
    public $attachmentUpload = null;

    /** @return Collection<int, PatientAttachment> the latest first */
    public function patientAttachments(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', PatientAttachment::class), 403);

        return $this->getRecord()->attachments()->with('author.profile')->latest()->latest('id')->get();
    }

    public function updatedAttachmentUpload(): void
    {
        abort_unless(auth()->user()->can('create', PatientAttachment::class), 403);

        try {
            $this->validate(
                ['attachmentUpload' => ['required', 'file', 'mimes:'.implode(',', PatientAttachment::MIMES), 'max:'.PatientAttachment::MAX_KB]],
                [
                    'attachmentUpload.mimes' => 'Puoi caricare solo file PNG, JPG o PDF.',
                    'attachmentUpload.max' => 'Il file può essere al massimo di 5MB.',
                ],
            );
        } catch (ValidationException $e) {
            $this->cleanAttachmentUpload();

            throw $e;
        }

        $attachment = PatientAttachment::store($this->getRecord(), $this->attachmentUpload);
        $this->cleanAttachmentUpload();

        Notification::make()->title('Allegato caricato')->body($attachment->original_name)->success()->send();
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

    public static function attachmentSize(PatientAttachment $attachment): string
    {
        $bytes = $attachment->size;

        return match (true) {
            $bytes < 1024 => "{$bytes} B",
            $bytes < 1048576 => number_format($bytes / 1024, 1, ',', '.').' KB',
            default => number_format($bytes / 1048576, 1, ',', '.').' MB',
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
    private function cleanAttachmentUpload(): void
    {
        if ($this->attachmentUpload && method_exists($this->attachmentUpload, 'delete')) {
            $this->attachmentUpload->delete();
        }
        $this->attachmentUpload = null;
    }
}
