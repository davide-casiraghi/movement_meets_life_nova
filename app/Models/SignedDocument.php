<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Forms of the Modulistica signed by a patient or a legal representative with a simple
 * electronic signature (FES, see App\Services\Gestionale\DocumentSigning): the handwritten
 * signature drawn on the screen, in the PDF with a last page that records who signed, when,
 * from which device and the SHA-256 of what was signed.
 *
 * Health data: the PDF is encrypted with the APP_KEY on the private disk (FOLDER, in the
 * backup) under a random name. Evidence of the consents: never changed after signing.
 */
class SignedDocument extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    public const DISK = 'private';

    public const FOLDER = 'signed-documents';

    protected $fillable = [
        'patient_id',
        'signer',
        'signer_name',
        'forms',
        'consents',
        'pdf_path',
        'pdf_size',
        'content_hash',
        'pdf_hash',
        'signed_at',
        'ip_address',
        'user_agent',
        'created_by',
    ];

    protected $hidden = ['signer_name'];

    protected function casts(): array
    {
        return [
            'signer_name' => 'encrypted',
            'forms' => 'array',
            'consents' => 'array',
            'pdf_size' => 'integer',
            'signed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The file goes with its row (only when the patient is deleted for good).
        static::deleted(fn (self $document) => self::disk()->delete($document->pdf_path));
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    /** The signed PDF, decrypted. */
    public function pdf(): string
    {
        return Crypt::decrypt(self::disk()->get($this->pdf_path));
    }

    /** "Consenso informato, GDPR - Consenso al trattamento..." */
    public function title(): string
    {
        return collect($this->forms)->pluck('name')->join(', ');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /** "Firma a distanza": the link through which it was signed (null: signed in the practice). */
    public function signatureRequest(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SignatureRequest::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
